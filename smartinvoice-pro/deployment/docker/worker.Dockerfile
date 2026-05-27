FROM smartinvoice/backend:latest
USER root
RUN apk add --no-cache supervisor
USER www-data
CMD ["php", "artisan", "horizon"]
