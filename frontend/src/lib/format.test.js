// Jalankan: npm test
import assert from 'node:assert/strict';
import test from 'node:test';
import { addMonthsClamped, rupiah } from './format.js';

test('tanggal berulang 29-31 jatuh ke hari terakhir bulan pendek', () => {
  assert.equal(addMonthsClamped('2026-01-31', 1), '2026-02-28');
  assert.equal(addMonthsClamped('2028-01-31', 1), '2028-02-29');
  assert.equal(addMonthsClamped('2026-01-31', 2), '2026-03-31');
  assert.equal(addMonthsClamped('2026-11-15', 2), '2027-01-15');
});

test('format rupiah tanpa desimal', () => {
  assert.match(rupiah(1250000), /^Rp\s?1\.250\.000$/);
});
