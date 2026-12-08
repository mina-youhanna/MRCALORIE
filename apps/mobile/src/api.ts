export const colors = {
  bg: '#F6F3FB',
  ink: '#241B3A',
  card: '#FFFFFF',
  purple: '#7C3AED',
  purpleDark: '#6425D6',
  purpleSoft: '#F3E8FF',
  green: '#1FA971',
  greenSoft: '#E7F8EF',
  clay: '#E11D48',
  muted: '#6E6484',
  line: '#E8E1F4',
};

export const disclaimer =
  'القيم تقديرية وليست وصفة طبية. الصورة لا تعرف الوزن ولا كمية الزيت بدقة.';

export const API_URL = process.env.EXPO_PUBLIC_API_URL ?? 'http://127.0.0.1:8000';

export function today(): string {
  const date = new Date();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${date.getFullYear()}-${month}-${day}`;
}

export async function api<T = any>(
  path: string,
  options: { method?: string; token?: string | null; body?: unknown; form?: FormData } = {},
): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' };
  if (options.token) headers.Authorization = `Bearer ${options.token}`;
  let body: BodyInit | undefined;
  if (options.form) {
    body = options.form;
  } else if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(options.body);
  }
  const response = await fetch(`${API_URL}/api${path}`, {
    method: options.method ?? 'GET',
    headers,
    body,
  });
  const json = await response.json().catch(() => ({}));
  if (!response.ok) {
    const message = json.message || 'تعذر تنفيذ الطلب.';
    throw new Error(message);
  }
  return json as T;
}
