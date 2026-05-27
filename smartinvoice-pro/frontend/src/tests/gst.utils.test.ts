import { describe, it, expect } from 'vitest';

// Pure utility under test — keeps frontend GST math in sync with backend.
function computeLineTotal(qty: number, price: number, discount: number, gstRate: number, withGst: boolean) {
  const taxable = Math.max(0, qty * price - discount);
  const tax = withGst ? (taxable * gstRate) / 100 : 0;
  return Math.round((taxable + tax) * 100) / 100;
}

describe('GST line math', () => {
  it('without GST returns taxable', () => {
    expect(computeLineTotal(2, 500, 0, 18, false)).toBe(1000);
  });
  it('applies GST after discount', () => {
    // (2*500 - 100) = 900 + 18% = 1062
    expect(computeLineTotal(2, 500, 100, 18, true)).toBe(1062);
  });
  it('handles zero gst rate', () => {
    expect(computeLineTotal(1, 1000, 0, 0, true)).toBe(1000);
  });
});
