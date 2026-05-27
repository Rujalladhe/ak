# 13. Deployment Guide

## 13.1 Prerequisites

### System Requirements
- Docker Engine 20.10+
- Docker Compose 2.0+ (or use `docker compose` CLI v2)
- Kubernetes 1.24+ (for K8s deployments)
- 4GB RAM minimum for full stack locally
- 20GB disk for databases and file storage

### Credentials
- MongoDB Atlas or self-hosted cluster (production: sharded, replicated)
- Redis (production: Redis Cluster or Sentinel)
- Razorpay / Stripe API keys
- WhatsApp Business Account + Meta Cloud API token
- SMTP provider (SendGrid, AWS SES, or self-hosted)
- AWS S3 or similar for backups and file storage

---

## 13.2 Local Development Setup

### Step 1: Environment
```bash
cd smartinvoice-pro
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env
```

### Step 2: Database & Cache
If using Docker Compose:
```bash
cd deployment/docker
docker compose up -d mongo redis
```

Wait for replica set initialization:
```bash
docker exec ak-mongo mongosh --eval "rs.initiate({_id: 'rs0', members: [{_host: 'mongo:27017', _id: 0}]})"
```

Or, if using managed services, update `.env`:
```
MONGODB_URI=mongodb+srv://user:pass@cluster.mongodb.net/smartinvoice?replicaSet=atlas-xxx
REDIS_URL=redis://user:pass@redis.example.com:6379
```

### Step 3: Backend
```bash
cd backend
composer install
php artisan key:generate
php artisan config:cache
php artisan route:cache
php artisan db:seed
```

Start the dev server:
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Or, via Docker:
```bash
docker compose up -d api worker
docker exec ak-api php artisan migrate:fresh --seed
```

### Step 4: Frontend
```bash
cd frontend
npm install
npm run dev
```

Access at `http://localhost:5173`.

---

## 13.3 Docker Compose (Full Stack)

### Start all services
```bash
cd deployment/docker
docker compose up -d
```

Services will start in order:
1. **mongo** – MongoDB on port 27017 (replica set)
2. **redis** – Redis on port 6379
3. **api** – PHP-FPM (internal port 9000)
4. **worker** – Horizon queue processor
5. **web** – Frontend Nginx on port 3000
6. **nginx** – Reverse proxy on port 80 (→ 443 with cert)

### Verify health
```bash
docker compose ps
docker compose logs api
docker compose logs worker
```

### Database initialization
```bash
docker exec smartinvoice-pro-api-1 php artisan migrate:fresh --seed
docker exec smartinvoice-pro-api-1 php artisan db:seed --class=TemplateSeeder
```

### Run tests
```bash
docker exec smartinvoice-pro-api-1 php artisan test --env=testing
```

---

## 13.4 Kubernetes Deployment

### Prerequisites
- kubectl configured to your cluster
- Ingress controller (nginx-ingress, AWS ALB, etc.)
- cert-manager for SSL automation
- Persistent Volume provisioner (EBS, GCE Persistent Disk, etc.)

### Deployment strategy

**1. Secrets**
```bash
kubectl create secret generic smartinvoice \
  --from-literal=app-key=base64:... \
  --from-literal=jwt-secret=... \
  --from-literal=mongodb-uri=mongodb+srv://... \
  --from-literal=redis-url=redis://... \
  --from-literal=razorpay-key=... \
  --from-literal=razorpay-secret=... \
  --from-literal=whatsapp-token=... \
  --from-literal=smtp-password=... \
  -n smartinvoice
```

**2. MongoDB & Redis (external or helm charts)**
```bash
# Option A: helm
helm repo add bitnami https://charts.bitnami.com/bitnami
helm install mongo bitnami/mongodb --namespace smartinvoice -f values-mongo.yaml
helm install redis bitnami/redis --namespace smartinvoice -f values-redis.yaml

# Option B: MongoDB Atlas / AWS ElastiCache (recommended for production)
```

**3. Apply manifests**
```bash
kubectl apply -f deployment/kubernetes/
```

Manifests include:
- `api-deploy.yml` – PHP API with 3 replicas, HPA (3–20), rolling updates
- `worker-deploy.yml` – Horizon workers (2 replicas for redundancy)
- `frontend-deploy.yml` – React frontend (2 replicas)
- `nginx-configmap.yml` – Reverse proxy config
- `ingress.yml` – SSL termination, hostname routing
- `pvc.yml` – Persistent volumes for `/storage` and PDFs

**4. Verify rollout**
```bash
kubectl rollout status deployment/smartinvoice-api -n smartinvoice
kubectl rollout status deployment/smartinvoice-worker -n smartinvoice
kubectl logs -f deployment/smartinvoice-api -n smartinvoice
```

**5. Run migrations**
```bash
kubectl run -it --rm migration \
  --image=smartinvoice/backend:latest \
  --restart=Never \
  --env="MONGODB_URI=..." \
  --command php artisan migrate
```

---

## 13.5 SSL/TLS Configuration

### Docker Compose
Edit `deployment/nginx/nginx.conf`:
```nginx
server {
    listen 443 ssl http2;
    server_name smartinvoice.example.com;
    
    ssl_certificate     /etc/nginx/certs/cert.pem;
    ssl_certificate_key /etc/nginx/certs/key.pem;
    ssl_protocols       TLSv1.2 TLSv1.3;
    ssl_ciphers         HIGH:!aNULL:!MD5;
    ssl_prefer_server_ciphers on;
    ssl_session_cache   shared:SSL:10m;
    ssl_session_timeout 10m;
}

server {
    listen 80;
    server_name smartinvoice.example.com;
    return 301 https://$server_name$request_uri;
}
```

Mount certs:
```yaml
# docker-compose.yml
volumes:
  - ./certs/cert.pem:/etc/nginx/certs/cert.pem:ro
  - ./certs/key.pem:/etc/nginx/certs/key.pem:ro
```

### Kubernetes
Use cert-manager:
```bash
kubectl apply -f https://github.com/cert-manager/cert-manager/releases/download/v1.13.0/cert-manager.yaml
```

Create issuer:
```yaml
apiVersion: cert-manager.io/v1
kind: ClusterIssuer
metadata:
  name: letsencrypt-prod
spec:
  acme:
    server: https://acme-v02.api.letsencrypt.org/directory
    email: ops@smartinvoice.com
    privateKeySecretRef:
      name: letsencrypt-prod
    solvers:
      - http01:
          ingress:
            class: nginx
```

Add to Ingress:
```yaml
apiVersion: networking.k8s.io/v1
kind: Ingress
metadata:
  annotations:
    cert-manager.io/cluster-issuer: letsencrypt-prod
spec:
  tls:
    - hosts:
        - smartinvoice.example.com
      secretName: smartinvoice-tls
  rules:
    - host: smartinvoice.example.com
      http:
        paths:
          - path: /
            pathType: Prefix
            backend:
              service:
                name: smartinvoice-frontend
                port: { number: 80 }
```

---

## 13.6 Environment Variables

### Backend `.env`
```
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://smartinvoice.example.com/api/v1

MONGODB_URI=mongodb+srv://user:pass@cluster.mongodb.net/smartinvoice_prod?replicaSet=...
REDIS_URL=redis://password@redis.example.com:6379/0
REDIS_CACHE_URL=redis://password@redis.example.com:6379/1

JWT_SECRET=...
JWT_TTL=15
JWT_REFRESH_TTL=43200

RAZORPAY_KEY_ID=...
RAZORPAY_KEY_SECRET=...

STRIPE_PUBLIC_KEY=...
STRIPE_SECRET_KEY=...

WHATSAPP_PHONE_NUMBER_ID=...
WHATSAPP_BUSINESS_ACCOUNT_ID=...
WHATSAPP_ACCESS_TOKEN=...
WHATSAPP_API_VERSION=v18.0

MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=...
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@smartinvoice.example.com
MAIL_FROM_NAME="SmartInvoice Pro"

AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=smartinvoice-prod-storage

LOG_CHANNEL=stack
LOG_LEVEL=warning
SENTRY_DSN=https://key@sentry.io/project
```

### Frontend `.env`
```
VITE_API_URL=https://smartinvoice.example.com/api/v1
VITE_APP_NAME="SmartInvoice Pro"
VITE_ENVIRONMENT=production
```

---

## 13.7 Database Backups

### Automated daily backups (Docker)
Edit `deployment/scripts/backup.sh`:
```bash
#!/bin/bash
set -e

DATE=$(date +%Y-%m-%d-%H%M%S)
BACKUP_DIR="/backups/$DATE"

# MongoDB dump
mongodump --uri="${MONGODB_URI}" --out="${BACKUP_DIR}/mongo"

# Storage files
tar czf "${BACKUP_DIR}/storage.tar.gz" /storage

# Upload to S3
aws s3 sync "${BACKUP_DIR}" "s3://smartinvoice-backups/$DATE/"

# Cleanup old backups (30 days)
find /backups -mtime +30 -type d -exec rm -rf {} \;
```

Schedule via cron:
```bash
0 2 * * * /opt/smartinvoice/backup.sh >> /var/log/smartinvoice-backup.log 2>&1
```

### Kubernetes
Use a CronJob:
```yaml
apiVersion: batch/v1
kind: CronJob
metadata:
  name: smartinvoice-backup
  namespace: smartinvoice
spec:
  schedule: "0 2 * * *"
  jobTemplate:
    spec:
      template:
        spec:
          serviceAccountName: smartinvoice-backup
          containers:
            - name: backup
              image: mongo:latest
              command:
                - /bin/sh
                - -c
                - |
                  mongodump --uri=$MONGODB_URI --out=/backup/mongo
                  tar czf /backup/storage.tar.gz -C /storage .
                  aws s3 sync /backup s3://smartinvoice-backups/$(date +\%Y-\%m-\%d)/
              env:
                - name: MONGODB_URI
                  valueFrom:
                    secretKeyRef:
                      name: smartinvoice
                      key: mongodb-uri
          restartPolicy: OnFailure
```

---

## 13.8 Monitoring & Logging

### Docker Compose
Use Sentry for error tracking:
```bash
# Set SENTRY_DSN in .env
```

View logs:
```bash
docker compose logs -f api
docker compose logs -f worker
```

### Kubernetes
Deploy ELK / Datadog / New Relic via helm:
```bash
# Example: Datadog
helm install datadog datadog/datadog \
  --set datadog.apiKey=$DD_API_KEY \
  --set datadog.appKey=$DD_APP_KEY \
  -n smartinvoice
```

---

## 13.9 Scaling

### Horizontal scaling (Kubernetes)
Adjust HPA in `api-deploy.yml`:
```yaml
autoscaling:
  minReplicas: 5
  maxReplicas: 50
  targetCPUUtilizationPercentage: 70
```

Monitor CPU/memory:
```bash
kubectl top nodes
kubectl top pods -n smartinvoice
```

### Database sharding (MongoDB)
For >10M documents, enable sharding:
```bash
mongosh
use admin
sh.enableSharding("smartinvoice")
sh.shardCollection("smartinvoice.invoices", { tenant_id: 1, created_at: -1 })
sh.shardCollection("smartinvoice.quotations", { tenant_id: 1, created_at: -1 })
```

### Redis replication
Use Redis Cluster for high availability:
```bash
redis-cli --cluster create node1:6379 node2:6379 node3:6379 \
  node4:6379 node5:6379 node6:6379 --cluster-replicas 1
```

---

## 13.10 Rollback

### Docker Compose
```bash
docker compose down
git checkout previous-commit
docker compose pull
docker compose up -d
docker exec smartinvoice-pro-api-1 php artisan migrate
```

### Kubernetes
```bash
kubectl rollout history deployment/smartinvoice-api -n smartinvoice
kubectl rollout undo deployment/smartinvoice-api -n smartinvoice --to-revision=5
kubectl rollout status deployment/smartinvoice-api -n smartinvoice
```

---

## 13.11 Common Issues

| Issue | Solution |
|-------|----------|
| MongoDB connection refused | Check MONGODB_URI, replica set status: `rs.status()` |
| Redis timeout on queue jobs | Increase Redis memory, check network connectivity |
| Horizon workers not processing | Check supervisor status: `supervisorctl status`, logs in `/var/log/supervisor` |
| JWT token expired for long-running jobs | Use `php artisan queue:work` with `--timeout=3600` |
| PDF generation timeout | Increase DomPDF timeout: `DomPDF\DomPDF::setDefaultMediaType()` |
| WhatsApp messages not sending | Verify token validity, phone number format, Meta Business Account status |
| Rate limiter blocking legitimate traffic | Tune `RateLimitTenant` middleware, increase per-IP limits |
| S3 upload failing | Check IAM permissions, bucket policy, region in `.env` |

