export type DraftItem = {
  food_id?: number | null;
  name_ar: string;
  grams: number;
  confidence?: number;
  matched?: boolean;
  alternatives?: Array<{ name_ar: string }>;
  calories?: number | null;
  protein_g?: number | null;
  carbs_g?: number | null;
  fat_g?: number | null;
  calories_per_100g?: number | null;
  protein_per_100g?: number | null;
  carbs_per_100g?: number | null;
  fat_per_100g?: number | null;
};

function scaled(per100: number | null | undefined, grams: number): number | null {
  if (per100 == null) return null;
  return Math.round((per100 * grams) / 100 * 10) / 10;
}

export function changeGrams(items: DraftItem[], index: number, grams: string): DraftItem[] {
  return items.map((item, itemIndex) => {
    if (itemIndex !== index) return item;
    const nextGrams = Number(grams) || 0;
    if (item.calories_per_100g == null) {
      return { ...item, grams: nextGrams, calories: null, protein_g: null, carbs_g: null, fat_g: null };
    }
    return {
      ...item,
      grams: nextGrams,
      calories: scaled(item.calories_per_100g, nextGrams),
      protein_g: scaled(item.protein_per_100g, nextGrams),
      carbs_g: scaled(item.carbs_per_100g, nextGrams),
      fat_g: scaled(item.fat_per_100g, nextGrams),
    };
  });
}

export function needsReview(item: DraftItem): boolean {
  return item.matched === false || (item.confidence ?? 1) < 0.45 || (item.alternatives?.length ?? 0) > 0 || item.calories == null;
}

export function confirmBody(
  analysisId: number,
  eatenOn: string,
  mealType: string,
  name: string,
  items: DraftItem[],
) {
  return {
    analysis_id: analysisId,
    eaten_on: eatenOn,
    meal_type: mealType,
    name,
    items: items
      .filter((item) => item.food_id && item.grams >= 1)
      .map((item) => ({ food_id: item.food_id, grams: item.grams })),
  };
}
