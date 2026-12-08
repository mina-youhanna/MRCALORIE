import assert from 'node:assert/strict';
import test from 'node:test';
import { changeGrams, confirmBody, needsReview } from './analysisState.ts';

test('editing grams rescales database nutrients and leaves missing nutrition empty', () => {
  const next = changeGrams([
    {
      name_ar: 'أرز أبيض',
      grams: 100,
      calories: 130,
      calories_per_100g: 130,
      protein_per_100g: 2.7,
      carbs_per_100g: 28,
      fat_per_100g: 0.3,
      matched: true,
      food_id: 1,
    },
  ], 0, '150');
  assert.equal(next[0].grams, 150);
  assert.equal(next[0].calories, 195);
  assert.equal(next[0].protein_g, 4.1);

  const missing = changeGrams([{ name_ar: 'غير معروف', grams: 40, calories: 999, matched: false }], 0, '80');
  assert.equal(missing[0].calories, null);
});

test('uncertain and missing foods need review', () => {
  assert.equal(needsReview({ name_ar: 'طبق', grams: 100, matched: false, calories: null }), true);
  assert.equal(needsReview({ name_ar: 'كشري', grams: 400, matched: true, confidence: 0.9, calories: 600, alternatives: [] }), false);
});

test('confirm sends only approved database foods', () => {
  const body = confirmBody(4, '2026-12-08', 'lunch', 'غدا', [
    { food_id: 2, name_ar: 'بيض مسلوق', grams: 100 },
    { food_id: null, name_ar: 'غير معروف', grams: 40 },
  ]);
  assert.deepEqual(body.items, [{ food_id: 2, grams: 100 }]);
  assert.equal(body.analysis_id, 4);
});
