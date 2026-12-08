import { useState } from 'react';
import { ActivityIndicator, Alert, Image, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { changeGrams, confirmBody, needsReview } from './analysisState';
import { api, colors, disclaimer, today } from './api';
import { useSession, User } from './session';
import { Button, Card, ErrorText, Field, IconBadge, Logo, ScreenTitle } from './ui';

const page = { flex: 1, backgroundColor: colors.bg, padding: 20 };

function useToken() {
  return useSession((state) => state.token);
}

export function AuthScreen() {
  const setAuth = useSession((state) => state.setAuth);
  const [mode, setMode] = useState<'login' | 'register' | 'forgot'>('login');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [error, setError] = useState('');
  const [info, setInfo] = useState('');

  async function submit() {
    setError('');
    setInfo('');
    try {
      if (mode === 'forgot') {
        await api('/auth/forgot-password', { method: 'POST', body: { email } });
        setInfo('إذا كان البريد مسجلًا سنرسل رابط الاستعادة. في التشغيل المحلي الرسالة تُكتب في سجل الخادم.');
        return;
      }
      const path = mode === 'register' ? '/auth/register' : '/auth/login';
      const body =
        mode === 'register'
          ? { name, email, password, password_confirmation: passwordConfirmation }
          : { email, password };
      const result = await api<{ token: string; user: User }>(path, { method: 'POST', body });
      setAuth(result.token, result.user);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر الدخول');
    }
  }

  async function social(provider: 'google' | 'apple') {
    setError('');
    try {
      await api(`/auth/${provider}`, {
        method: 'POST',
        body: provider === 'google' ? { id_token: 'missing' } : { identity_token: 'missing' },
      });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'التسجيل الاجتماعي غير متاح');
    }
  }

  return (
    <ScrollView contentContainerStyle={[page, { paddingTop: 36 }]}>
      <Logo />
      <ErrorText message={error} />
      {info ? <Text style={styles.note}>{info}</Text> : null}
      {mode === 'register' ? <Field label="الاسم" value={name} onChangeText={setName} /> : null}
      <Field label="البريد" value={email} onChangeText={setEmail} keyboardType="email-address" ltr />
      {mode !== 'forgot' ? (
        <Field label="كلمة المرور" value={password} onChangeText={setPassword} secureTextEntry />
      ) : null}
      {mode === 'register' ? (
        <Field label="تأكيد كلمة المرور" value={passwordConfirmation} onChangeText={setPasswordConfirmation} secureTextEntry />
      ) : null}
      <Button label={mode === 'login' ? 'ابدأ الآن' : mode === 'register' ? 'إنشاء حساب' : 'إرسال الرابط'} onPress={submit} />
      <Button label="تسجيل بـ Google" tone="ghost" onPress={() => social('google')} />
      <Button label="تسجيل بـ Apple" tone="ghost" onPress={() => social('apple')} />
      <Button
        label={mode === 'login' ? 'حساب جديد' : 'عندي حساب'}
        tone="ghost"
        onPress={() => setMode(mode === 'login' ? 'register' : 'login')}
      />
      {mode === 'login' ? (
        <Button label="نسيت كلمة المرور" tone="ghost" onPress={() => setMode('forgot')} />
      ) : null}
    </ScrollView>
  );
}

export function OnboardingScreen() {
  const token = useToken();
  const setUser = useSession((state) => state.setUser);
  const user = useSession((state) => state.user);
  const [step, setStep] = useState(0);
  const [sex, setSex] = useState<'male' | 'female'>('male');
  const [age, setAge] = useState('30');
  const [height, setHeight] = useState('175');
  const [weight, setWeight] = useState('80');
  const [target, setTarget] = useState('74');
  const [activity, setActivity] = useState('moderate');
  const [goal, setGoal] = useState('lose');
  const [days, setDays] = useState('3');
  const [pregnant, setPregnant] = useState(false);
  const [allergies, setAllergies] = useState('');
  const [preferences, setPreferences] = useState('');
  const [error, setError] = useState('');
  const [result, setResult] = useState<any>(null);

  async function finish() {
    setError('');
    try {
      const response = await api<any>('/onboarding', {
        method: 'POST',
        token,
        body: {
          sex,
          age: Number(age),
          height_cm: Number(height),
          weight_kg: Number(weight),
          target_weight_kg: Number(target),
          activity_level: activity,
          goal,
          workout_days_per_week: Number(days),
          is_pregnant: pregnant,
          allergies,
          food_preferences: preferences,
        },
      });
      setResult(response.targets);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر حفظ البيانات');
    }
  }

  if (result) {
    return (
      <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
        <ScreenTitle title="هدف اليوم" subtitle={result.disclaimer} />
        <Card>
          <Text style={styles.big}>{result.calories} سعرة</Text>
          <Text style={styles.note}>حرق تقديري {result.tdee} · BMR {result.bmr}</Text>
          <Text style={styles.note}>بروتين {result.protein_g} جم · كربوهيدرات {result.carbs_g} جم · دهون {result.fat_g} جم</Text>
          {result.safety_note ? <Text style={styles.note}>{result.safety_note}</Text> : null}
        </Card>
        <Button label="ابدأ اليوم" onPress={() => user && setUser({ ...user, onboarding_completed: true })} />
      </ScrollView>
    );
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <ScreenTitle title="بياناتك" subtitle="هنحسب احتياجك. الأرقام تقديرية ومش تشخيص." />
      <ErrorText message={error} />
      {step === 0 ? (
        <>
          <Choice label="ذكر" active={sex === 'male'} onPress={() => setSex('male')} />
          <Choice label="أنثى" active={sex === 'female'} onPress={() => setSex('female')} />
          <Field label="العمر" value={age} onChangeText={setAge} keyboardType="numeric" />
        </>
      ) : null}
      {step === 1 ? (
        <>
          <Field label="الطول بالسم" value={height} onChangeText={setHeight} keyboardType="numeric" />
          <Field label="الوزن الحالي كجم" value={weight} onChangeText={setWeight} keyboardType="decimal-pad" />
          <Field label="الوزن المستهدف كجم" value={target} onChangeText={setTarget} keyboardType="decimal-pad" />
        </>
      ) : null}
      {step === 2 ? (
        <>
          <Text style={styles.section}>الأسئلة</Text>
          <Text style={styles.note}>نشاطك في اليوم</Text>
          {[
            ['sedentary', 'خامل'],
            ['light', 'حركة خفيفة'],
            ['moderate', 'متوسط'],
            ['active', 'نشيط'],
            ['very_active', 'نشيط جدًا'],
          ].map(([value, label]) => (
            <Choice key={value} label={label} active={activity === value} onPress={() => setActivity(value)} />
          ))}
          <Field label="أيام التمرين في الأسبوع" value={days} onChangeText={setDays} keyboardType="numeric" />
          <Text style={styles.section}>البرنامج</Text>
          {[
            ['lose', 'خسارة الوزن'],
            ['gain', 'بناء العضلات'],
            ['maintain', 'تثبيت الوزن'],
          ].map(([value, label]) => (
            <Choice key={value} label={label} active={goal === value} onPress={() => setGoal(value)} />
          ))}
        </>
      ) : null}
      {step === 3 ? (
        <>
          {sex === 'female' ? (
            <Choice label={pregnant ? 'حامل: نعم' : 'حامل: لا'} active={pregnant} onPress={() => setPregnant(!pregnant)} />
          ) : null}
          <Field label="حساسيات (اختياري)" value={allergies} onChangeText={setAllergies} />
          <Field label="تفضيلات الأكل (اختياري)" value={preferences} onChangeText={setPreferences} />
        </>
      ) : null}
      <Button
        label={step < 3 ? 'التالي' : 'احسب هدفي'}
        onPress={() => (step < 3 ? setStep(step + 1) : finish())}
      />
    </ScrollView>
  );
}

function Choice({ label, active, onPress }: { label: string; active: boolean; onPress: () => void }) {
  return (
    <Pressable onPress={onPress} style={[styles.choice, active && styles.choiceOn]}>
      <Text style={{ textAlign: 'right', color: active ? colors.purple : colors.ink, fontWeight: '700' }}>{label}</Text>
    </Pressable>
  );
}

function Mini({
  label,
  value,
  glyph,
  background,
  color,
}: {
  label: string;
  value: string | number;
  glyph: string;
  background: string;
  color: string;
}) {
  return (
    <View style={styles.mini}>
      <IconBadge glyph={glyph} background={background} color={color} size={36} />
      <Text style={styles.miniValue}>{value}</Text>
      <Text style={styles.note}>{label}</Text>
    </View>
  );
}

export function HomeScreen({ navigation }: { navigation: any }) {
  const token = useToken();
  const user = useSession((state) => state.user);
  const queryClient = useQueryClient();
  const day = useQuery({
    queryKey: ['day', today()],
    queryFn: () => api<any>(`/days/${today()}`, { token }),
  });
  const data = day.data;

  async function addWater() {
    await api('/water', { method: 'POST', token, body: { ml: 250 } });
    queryClient.invalidateQueries({ queryKey: ['day', today()] });
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <View style={styles.headerRow}>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>{(user?.name || 'م').slice(0, 1)}</Text>
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.hello}>مرحباً، {user?.name || 'بك'}</Text>
          <Text style={styles.note}>لنحقق هدفك اليوم</Text>
        </View>
      </View>
      {day.isLoading ? <ActivityIndicator color={colors.purple} /> : null}
      {day.isLoading ? <Text style={styles.note}>بنحمّل يومك...</Text> : null}
      {day.isError ? (
        <View>
          <ErrorText message={(day.error as Error).message} />
          <Button label="إعادة المحاولة" tone="ghost" onPress={() => day.refetch()} />
        </View>
      ) : null}
      {data ? (
        <>
          <Card>
            <View style={styles.ringRow}>
              <Ring value={Math.max(0, data.remaining?.calories ?? 0)} max={data.targets?.calories ?? 0} caption="كالوري متبقي" />
              <View style={{ flex: 1, gap: 10 }}>
                <Stat label="المستهلك" value={Math.round(data.consumed?.calories ?? 0)} glyph="↓" background="#E7F8EF" color={colors.green} />
                <Stat label="الهدف" value={data.targets?.calories ?? '—'} glyph="◎" background="#F3E8FF" color={colors.purple} />
              </View>
            </View>
            <Macro label="بروتين" used={data.consumed.protein_g} goal={data.targets?.protein_g} tint="#E11D78" background="#FDE7F3" glyph="💪" />
            <Macro label="كربوهيدرات" used={data.consumed.carbs_g} goal={data.targets?.carbs_g} tint="#D39A00" background="#FFF4D6" glyph="🌾" />
            <Macro label="دهون" used={data.consumed.fat_g} goal={data.targets?.fat_g} tint="#F08A24" background="#FFE8D2" glyph="💧" />
          </Card>
          <Card>
            <View style={styles.macroLabel}>
              <Text style={styles.meal}>المياه</Text>
              <IconBadge glyph="💧" background="#E7F3FF" color="#3B82F6" size={36} />
            </View>
            <Text style={styles.note}>{data.water_ml} / {data.water_target_ml} مل</Text>
            {data.reminders_enabled && data.water_ml < data.water_target_ml ? (
              <Text style={styles.note}>تذكير: لسه فيه مياه لحد هدفك.</Text>
            ) : null}
            <Button label="كوب 250 مل" onPress={addWater} />
          </Card>
          <Text style={styles.section}>سجل اليوم</Text>
          {(data.meals ?? []).length === 0 ? <Text style={styles.note}>لسه ما سجلتش وجبة. صوّرها أو اكتبها.</Text> : null}
          <View style={styles.mealGrid}>
            {(data.meals ?? []).map((meal: any) => (
              <View key={meal.id} style={styles.mealTile}>
                <Text style={styles.meal}>{mealLabel(meal.meal_type)}</Text>
                <Text style={styles.note} numberOfLines={1}>{meal.name || 'وجبة'}</Text>
                <Text style={styles.kcal}>{meal.items.reduce((sum: number, item: any) => sum + Number(item.calories || 0), 0).toFixed(0)} سعرة</Text>
              </View>
            ))}
          </View>
          <Text style={styles.note}>{data.targets?.disclaimer}</Text>
        </>
      ) : null}
      <Button label="تقارير التقدم" tone="ghost" onPress={() => navigation.navigate('Weight')} />
      <Button label="سجّل وجبة يدوياً" tone="ghost" onPress={() => navigation.navigate('AddMeal')} />
    </ScrollView>
  );
}

function mealLabel(type: string) {
  return ({ breakfast: 'فطور', lunch: 'غداء', dinner: 'عشاء', snack: 'سناك' } as Record<string, string>)[type] || type;
}

function Ring({ value, max, caption }: { value: number; max: number; caption: string }) {
  const ratio = max > 0 ? Math.max(0, Math.min(1, value / max)) : 0;
  return (
    <View style={styles.ring}>
      <View
        style={[
          styles.ringArc,
          {
            borderTopColor: colors.purple,
            borderRightColor: ratio > 0.25 ? colors.green : 'transparent',
            borderBottomColor: ratio > 0.5 ? colors.green : 'transparent',
            borderLeftColor: ratio > 0.75 ? colors.purple : 'transparent',
          },
        ]}
      />
      <View style={styles.ringHole}>
        <Text style={styles.ringValue}>{Math.round(value)}</Text>
        <Text style={styles.ringCaption}>{caption}</Text>
      </View>
    </View>
  );
}

function Stat({ label, value, glyph, background, color }: { label: string; value: number | string; glyph: string; background: string; color: string }) {
  return (
    <View style={styles.stat}>
      <View style={styles.macroLine}>
        <IconBadge glyph={glyph} background={background} color={color} size={32} />
        <Text style={styles.note}>{label}</Text>
      </View>
      <Text style={styles.statValue}>{value}</Text>
    </View>
  );
}

function Macro({
  label,
  used,
  goal,
  tint,
  glyph,
  background,
}: {
  label: string;
  used: number;
  goal?: number;
  tint: string;
  glyph: string;
  background: string;
}) {
  const ratio = goal ? Math.min(1, used / goal) : 0;
  return (
    <View style={{ marginTop: 14 }}>
      <View style={styles.macroLine}>
        <Text style={styles.macroBig}>{goal != null ? `${Math.round(goal)}g` : `${Math.round(used)}g`}</Text>
        <View style={styles.macroLabel}>
          <Text style={styles.meal}>{label}</Text>
          <IconBadge glyph={glyph} background={background} color={tint} size={34} />
        </View>
      </View>
      <View style={styles.track}>
        <View style={[styles.fill, { width: `${ratio * 100}%`, backgroundColor: tint }]} />
      </View>
    </View>
  );
}

export function DiaryScreen({ navigation }: { navigation: any }) {
  const token = useToken();
  const queryClient = useQueryClient();
  const meals = useQuery({
    queryKey: ['meals', today()],
    queryFn: () => api<{ data: any[] }>(`/meals?date=${today()}`, { token }),
  });

  async function reuse(id: number) {
    await api(`/meals/${id}/reuse`, { method: 'POST', token, body: { eaten_on: today() } });
    queryClient.invalidateQueries({ queryKey: ['day', today()] });
    queryClient.invalidateQueries({ queryKey: ['meals', today()] });
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <ScreenTitle title="سجل اليوم" subtitle={today()} />
      {(meals.data?.data ?? []).map((meal) => (
        <Card key={meal.id}>
          <Text style={styles.meal}>{meal.name || meal.meal_type}</Text>
          {meal.items.map((item: any) => (
            <Text key={item.id} style={styles.note}>{item.name_ar} · {item.grams} جم · {item.calories} سعرة</Text>
          ))}
          <Button label="كرر الوجبة" tone="ghost" onPress={() => reuse(meal.id)} />
        </Card>
      ))}
      {(meals.data?.data ?? []).length === 0 && !meals.isLoading ? (
        <Card>
          <Text style={styles.meal}>السجل فاضي</Text>
          <Text style={styles.note}>لسه ما سجلتش وجبة النهاردة.</Text>
        </Card>
      ) : null}
      <Button label="إضافة يدوية" onPress={() => navigation.navigate('AddMeal')} />
    </ScrollView>
  );
}

export function ScannerScreen({ navigation }: { navigation: any }) {
  const token = useToken();
  const [text, setText] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState('');
  const [preview, setPreview] = useState('');

  async function analyzeText() {
    setError('');
    setBusy('بنقرأ الوصف...');
    try {
      const result = await api<{ data: any }>('/ai/food/text', { method: 'POST', token, body: { text } });
      navigation.navigate('Analysis', { draft: result.data, source: 'text', name: text });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر التحليل');
    } finally {
      setBusy('');
    }
  }

  async function analyzeImage(source: 'camera' | 'library') {
    setError('');
    const permission = source === 'camera'
      ? await ImagePicker.requestCameraPermissionsAsync()
      : await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setError('محتاجين إذن الكاميرا أو الصور عشان نحلّل الوجبة.');
      return;
    }
    const picker = source === 'camera'
      ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.6 })
      : await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.6 });
    if (picker.canceled || !picker.assets[0]) return;
    const asset = picker.assets[0];
    setPreview(asset.uri);
    setBusy('بنحلّل الصورة. الوزن تقدير مش قياس.');
    const form = new FormData();
    form.append('image', {
      uri: asset.uri,
      name: 'meal.jpg',
      type: asset.mimeType || 'image/jpeg',
    } as any);
    try {
      const result = await api<{ data: any }>('/ai/food/image', { method: 'POST', token, form });
      navigation.navigate('Analysis', { draft: result.data, source: 'image', name: 'وجبة مصورة' });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر تحليل الصورة');
    } finally {
      setBusy('');
    }
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <ScreenTitle title="ماسح الطعام الذكي" subtitle={disclaimer} />
      <ErrorText message={error} />
      <View style={styles.scannerFrame}>
        {preview ? (
          <Image source={{ uri: preview }} style={styles.previewFill} accessibilityLabel="معاينة صورة الوجبة" />
        ) : (
          <Text style={styles.scannerHint}>التقط صورة للوجبة</Text>
        )}
        {busy ? (
          <View style={styles.scannerBusy}>
            <ActivityIndicator color="#fff" />
            <Text style={styles.scannerBusyText}>{busy}</Text>
          </View>
        ) : null}
      </View>
      <View style={styles.pair}>
        <View style={{ flex: 1 }}>
          <Button
            label="كاميرا"
            icon={<IconBadge glyph="📷" background="#F3E8FF" color={colors.purple} size={32} />}
            onPress={() => analyzeImage('camera')}
            disabled={busy !== ''}
          />
        </View>
        <View style={{ flex: 1 }}>
          <Button
            label="من المعرض"
            tone="ghost"
            icon={<IconBadge glyph="🖼" background="#E7F8EF" color={colors.green} size={32} />}
            onPress={() => analyzeImage('library')}
            disabled={busy !== ''}
          />
        </View>
      </View>
      <Card>
        <Text style={styles.meal}>أو اكتب وجبتك</Text>
        <Field label="الوصف" value={text} onChangeText={setText} placeholder="أكلت نص فرخة مشوية و طبق رز وسلطة" />
        <Button label="حلّل النص" onPress={analyzeText} disabled={busy !== '' || text.trim().length < 2} />
      </Card>
    </ScrollView>
  );
}

export function AnalysisScreen({ route, navigation }: { route: any; navigation: any }) {
  const token = useToken();
  const queryClient = useQueryClient();
  const [items, setItems] = useState<any[]>(route.params.draft.items);
  const [mealType, setMealType] = useState('lunch');
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);
  const draft = route.params.draft;

  async function save() {
    setError('');
    if (!draft.analysis_id) {
      setError('التحليل مش جاهز للحفظ. أعد المحاولة.');
      return;
    }
    if (items.some((item) => !item.food_id || item.grams < 1 || item.grams > 2000)) {
      setError('كل صنف محتاج طعام من القاعدة وكمية بين 1 و 2000 جم.');
      return;
    }
    setSaving(true);
    try {
      await api('/ai/food/confirm', {
        method: 'POST',
        token,
        body: confirmBody(draft.analysis_id, today(), mealType, route.params.name, items),
      });
      queryClient.invalidateQueries({ queryKey: ['day', today()] });
      navigation.goBack();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر الحفظ');
    } finally {
      setSaving(false);
    }
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <ScreenTitle title="نتيجة التحليل" subtitle={draft.disclaimer} />
      <Text style={styles.note}>{draft.uncertainty}</Text>
      {draft.clarification ? <Text style={styles.note}>{draft.clarification}</Text> : null}
      <ErrorText message={error} />
      {items.length === 0 ? <Text style={styles.note}>مافيش أصناف. ارجع واكتب الوجبة أو صوّرها تاني.</Text> : null}
      {items.map((item, index) => (
        <Card key={`${item.query}-${index}`}>
          <View style={styles.macroLine}>
            <Text style={styles.confidence}>{Math.round((item.confidence || draft.confidence || 0) * 100)}٪ ثقة</Text>
            <View style={{ flex: 1 }}>
              <Text style={styles.meal}>{item.name_ar}</Text>
              {item.name_en ? <Text style={styles.note}>{item.name_en}</Text> : null}
            </View>
          </View>
          {needsReview(item) ? <Text style={styles.note}>المطابقة غير مؤكدة. راجع الاسم والكمية.</Text> : <Text style={styles.note}>تم التعرف من قاعدة الطعام</Text>}
          <View style={styles.track}>
            <View style={[styles.fill, { width: `${Math.round((item.confidence || 0) * 100)}%`, backgroundColor: colors.green }]} />
          </View>
          {item.recipe_note ? <Text style={styles.note}>{item.recipe_note}</Text> : null}
          <Field label="الكمية المقدرة بالجرام" value={String(item.grams)} onChangeText={(value) => setItems(changeGrams(items, index, value))} keyboardType="numeric" />
          {item.calories == null ? (
            <Text style={styles.note}>القيمة الغذائية غير موجودة في القاعدة.</Text>
          ) : (
            <View style={styles.macroGrid}>
              <Mini label="كالوري" value={item.calories} glyph="🔥" background="#FFE8D2" color="#F08A24" />
              <Mini label="بروتين" value={`${item.protein_g} جم`} glyph="💪" background="#FDE7F3" color="#E11D78" />
              <Mini label="كربوهيدرات" value={`${item.carbs_g} جم`} glyph="🌾" background="#FFF4D6" color="#D39A00" />
              <Mini label="دهون" value={`${item.fat_g} جم`} glyph="💧" background="#E7F3FF" color="#3B82F6" />
            </View>
          )}
          <Text style={styles.note}>الأرقام من قاعدة الطعام حسب الكمية، والصورة لا تقيس الوزن.</Text>
          {(item.alternatives ?? []).map((alternative: any) => (
            <Text key={alternative.food_id} style={styles.note}>بديل محتمل: {alternative.name_ar}</Text>
          ))}
          <Button label="حذف الصنف" tone="ghost" onPress={() => setItems(items.filter((_, i) => i !== index))} />
        </Card>
      ))}
      {[
        ['breakfast', 'فطار'],
        ['lunch', 'غدا'],
        ['dinner', 'عشاء'],
        ['snack', 'سناك'],
      ].map(([value, label]) => (
        <Choice key={value} label={label} active={mealType === value} onPress={() => setMealType(value)} />
      ))}
      {saving ? <ActivityIndicator color={colors.purple} /> : null}
      <Button label="تأكيد وحفظ" onPress={save} disabled={saving || items.length === 0} />
    </ScrollView>
  );
}

export function AddMealScreen({ navigation }: { navigation: any }) {
  const token = useToken();
  const queryClient = useQueryClient();
  const [query, setQuery] = useState('كشري');
  const [foods, setFoods] = useState<any[]>([]);
  const [items, setItems] = useState<any[]>([]);
  const [grams, setGrams] = useState('100');
  const [favorite, setFavorite] = useState(false);
  const [error, setError] = useState('');

  async function search() {
    const result = await api<{ data: any[] }>(`/foods?q=${encodeURIComponent(query)}`, { token });
    setFoods(result.data);
  }

  async function save() {
    setError('');
    try {
      await api('/meals', {
        method: 'POST',
        token,
        body: {
          eaten_on: today(),
          meal_type: 'lunch',
          source: 'manual',
          name: items.map((item) => item.name_ar).join(' و '),
          is_favorite: favorite,
          items: items.map((item) => ({ food_id: item.food_id, grams: item.grams })),
        },
      });
      queryClient.invalidateQueries({ queryKey: ['day', today()] });
      queryClient.invalidateQueries({ queryKey: ['meals', today()] });
      navigation.goBack();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر الحفظ');
    }
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <ScreenTitle title="إضافة وجبة" subtitle="ابحث في الأكل المصري ثم عدّل الجرامات." />
      <ErrorText message={error} />
      <Field label="بحث" value={query} onChangeText={setQuery} />
      <Button label="بحث" onPress={search} />
      {foods.map((food) => (
        <Pressable
          key={food.id}
          style={styles.choice}
          onPress={() => setItems([...items, { food_id: food.id, name_ar: food.name_ar, grams: Number(grams) || food.common_portion_grams }])}
        >
          <Text style={styles.meal}>{food.name_ar}</Text>
          <Text style={styles.note}>{food.calories_per_100g} سعرة / 100 جم · {food.recipe_note}</Text>
        </Pressable>
      ))}
      <Field label="الكمية بالجرام قبل الإضافة" value={grams} onChangeText={setGrams} keyboardType="numeric" />
      {items.map((item, index) => (
        <Text key={index} style={styles.note}>{item.name_ar} · {item.grams} جم</Text>
      ))}
      <Choice label={favorite ? 'مفضلة: نعم' : 'احفظ كمفضلة'} active={favorite} onPress={() => setFavorite(!favorite)} />
      <Button label="حفظ" onPress={save} disabled={items.length === 0} />
    </ScrollView>
  );
}

const coachChips = ['فاضلي كام كالوري النهارده؟', 'آكل إيه عشان أكمل البروتين؟', 'اقترح عليا عشاء مناسب.', 'هل أنا ملتزم بهدف السعرات النهارده؟'];

export function CoachScreen() {
  const token = useToken();
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [sending, setSending] = useState(false);
  const messages = useQuery({
    queryKey: ['coach'],
    queryFn: () => api<{ data: any[] }>('/ai/chat/history', { token }),
  });
  const usage = useQuery({
    queryKey: ['ai-usage'],
    queryFn: () => api<{ data: any }>('/ai/usage', { token }),
  });
  const queryClient = useQueryClient();

  async function send(text = message) {
    if (text.trim().length < 2) return;
    setError('');
    setSending(true);
    try {
      await api('/ai/chat', { method: 'POST', token, body: { message: text } });
      setMessage('');
      queryClient.invalidateQueries({ queryKey: ['coach'] });
      queryClient.invalidateQueries({ queryKey: ['ai-usage'] });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'تعذر الإرسال');
    } finally {
      setSending(false);
    }
  }

  const coachUsage = usage.data?.data?.usage?.coach;

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <View style={styles.headerRow}>
        <View style={[styles.avatar, { backgroundColor: '#E7F3FF' }]}>
          <Text style={styles.avatarText}>🤖</Text>
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.hello}>مدرب التغذية الذكي</Text>
          <Text style={styles.note}>بيرد من سجل يومك. مش بيشخص ومش بيكتب أدوية.</Text>
        </View>
      </View>
      {coachUsage ? <Text style={styles.note}>رسائل متبقية اليوم: {coachUsage.remaining} من {coachUsage.limit}</Text> : null}
      <ErrorText message={error || (messages.isError ? 'تعذر تحميل المحادثة.' : '')} />
      {messages.isError ? <Button label="إعادة المحاولة" tone="ghost" onPress={() => messages.refetch()} /> : null}
      {messages.isLoading ? <ActivityIndicator color={colors.purple} /> : null}
      {(messages.data?.data ?? []).length === 0 && !messages.isLoading ? (
        <Card>
          <Text style={styles.meal}>أهلاً بك</Text>
          <Text style={styles.note}>اسأل عن المتبقي من سعراتك أو وجبة تناسب هدفك.</Text>
        </Card>
      ) : null}
      {(messages.data?.data ?? []).map((item) => (
        <View key={item.id} style={[styles.bubble, item.role === 'user' ? styles.bubbleUser : styles.bubbleCoach]}>
          <Text style={styles.note}>{item.role === 'user' ? 'أنت' : 'مستر كالوري'}</Text>
          <Text style={styles.meal}>{item.content}</Text>
        </View>
      ))}
      {sending ? <ActivityIndicator color={colors.purple} /> : null}
      <View style={styles.chips}>
        {coachChips.map((chip) => (
          <Pressable key={chip} onPress={() => send(chip)} style={styles.chip}>
            <Text style={styles.chipText}>{chip}</Text>
          </Pressable>
        ))}
      </View>
      <Field label="اكتب سؤالك هنا" value={message} onChangeText={setMessage} placeholder="اكتب سؤالك هنا..." />
      <Button label="إرسال" onPress={() => send()} disabled={sending} />
    </ScrollView>
  );
}

export function ProfileScreen({ navigation }: { navigation: any }) {
  const token = useToken();
  const user = useSession((state) => state.user);
  const clear = useSession((state) => state.clear);
  const [water, setWater] = useState('2500');
  const [reminders, setReminders] = useState(false);
  const [message, setMessage] = useState('');
  const subscription = useQuery({
    queryKey: ['subscription'],
    queryFn: () => api<any>('/subscription', { token }),
  });

  async function savePrefs() {
    await api('/preferences', {
      method: 'PUT',
      token,
      body: { water_target_ml: Number(water), reminders_enabled: reminders, reminder_time: '20:00' },
    });
    setMessage('تم حفظ التفضيلات. التذكير يظهر داخل اليوم لو المياه أقل من الهدف.');
  }

  async function restore() {
    const result = await api<any>('/subscription/restore', { method: 'POST', token });
    setMessage(result.message);
  }

  function remove() {
    Alert.alert('حذف الحساب', 'هيتمسح الحساب والوجبات والصور المرتبطة.', [
      { text: 'إلغاء', style: 'cancel' },
      {
        text: 'حذف',
        style: 'destructive',
        onPress: async () => {
          await api('/account', { method: 'DELETE', token });
          clear();
        },
      },
    ]);
  }

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <View style={styles.headerRow}>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>{(user?.name || 'م').slice(0, 1)}</Text>
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.hello}>{user?.name}</Text>
          <Text style={styles.note}>{user?.email}</Text>
        </View>
      </View>
      <Card>
        <Text style={styles.brandLock}>MRCALORIE {user?.is_premium ? 'Premium' : ''}</Text>
        <Text style={styles.meal}>{user?.is_premium ? 'بريميوم' : 'الخطة المجانية'}</Text>
        <Text style={styles.note}>تحليل صور بحد الخطة · محادثات المدرب · تسجيل يدوي بدون حد</Text>
        {subscription.isLoading ? <ActivityIndicator color={colors.purple} /> : null}
        {subscription.data?.price_egp != null ? (
          <Text style={styles.price}>{subscription.data.price_egp} ج.م / شهر</Text>
        ) : null}
        <Text style={styles.note}>{subscription.data?.message}</Text>
        <Button label="استعادة المشتريات" tone="ghost" onPress={restore} />
      </Card>
      <Field label="هدف المياه بالمل" value={water} onChangeText={setWater} keyboardType="numeric" />
      <Choice label={reminders ? 'التذكير مفعّل' : 'تفعيل تذكير المياه'} active={reminders} onPress={() => setReminders(!reminders)} />
      <Button label="حفظ الإعدادات" onPress={savePrefs} />
      {message ? <Text style={styles.note}>{message}</Text> : null}
        <Button label="تقارير التقدم" tone="ghost" onPress={() => navigation.navigate('Weight')} />
      <Button label="خروج" tone="ghost" onPress={async () => { await api('/auth/logout', { method: 'POST', token }).catch(() => undefined); clear(); }} />
      <Button label="حذف الحساب" tone="danger" onPress={remove} />
    </ScrollView>
  );
}

export function WeightScreen() {
  const token = useToken();
  const [weight, setWeight] = useState('');
  const [waist, setWaist] = useState('');
  const [note, setNote] = useState('');
  const [range, setRange] = useState<'week' | 'logs'>('week');
  const logs = useQuery({
    queryKey: ['weight'],
    queryFn: () => api<any>('/weight', { token }),
  });
  const week = useQuery({
    queryKey: ['week'],
    queryFn: () => api<any>('/summary/week', { token }),
  });
  const queryClient = useQueryClient();

  async function save() {
    await api('/weight', {
      method: 'POST',
      token,
      body: { weight_kg: Number(weight), waist_cm: waist ? Number(waist) : null },
    });
    setNote('اتسجل الوزن واتحسب الهدف من جديد. بص على الاتجاه مش على يوم واحد.');
    queryClient.invalidateQueries({ queryKey: ['weight'] });
    queryClient.invalidateQueries({ queryKey: ['day', today()] });
  }

  async function activity() {
    await api('/activities', { method: 'POST', token, body: { type: 'مشي', duration_minutes: 30 } });
    setNote('اتسجل 30 دقيقة مشي.');
  }

  const days = week.data?.days ?? [];
  const maxCalories = Math.max(1, ...days.map((day: any) => Number(day.calories) || 0));
  const latest = [...(logs.data?.data ?? [])].reverse()[0];

  return (
    <ScrollView contentContainerStyle={page} keyboardShouldPersistTaps="handled">
      <ScreenTitle title="تقارير التقدم" subtitle={logs.data?.note || week.data?.note} />
      <View style={styles.pair}>
        <View style={{ flex: 1 }}>
          <Choice label="أسبوعي" active={range === 'week'} onPress={() => setRange('week')} />
        </View>
        <View style={{ flex: 1 }}>
          <Choice label="الوزن" active={range === 'logs'} onPress={() => setRange('logs')} />
        </View>
      </View>
      {range === 'week' ? (
        <Card>
          <Text style={styles.meal}>سعرات الأسبوع</Text>
          {week.isLoading ? <ActivityIndicator color={colors.purple} /> : null}
          {days.length === 0 ? <Text style={styles.note}>لسه مفيش أيام في الملخص.</Text> : null}
          <View style={styles.chart}>
            {days.map((day: any) => (
              <View key={day.date} style={styles.barCol}>
                <View style={[styles.bar, { height: Math.max(6, (Number(day.calories) / maxCalories) * 90) }]} />
                <Text style={styles.barLabel}>{String(day.date).slice(8)}</Text>
              </View>
            ))}
          </View>
          {days.map((day: any) => (
            <Text key={`${day.date}-line`} style={styles.note}>{day.date}: {day.calories} / {day.target ?? '—'} سعرة</Text>
          ))}
        </Card>
      ) : (
        <Card>
          <Text style={styles.meal}>الوزن</Text>
          {latest ? <Text style={styles.price}>{latest.weight_kg} كجم</Text> : <Text style={styles.note}>لسه ما سجلتش وزن.</Text>}
          {logs.data?.target_weight_kg ? <Text style={styles.note}>الهدف {logs.data.target_weight_kg} كجم</Text> : null}
          {(logs.data?.data ?? []).map((log: any) => (
            <Text key={log.id} style={styles.note}>{String(log.logged_on).slice(0, 10)} · {log.weight_kg} كجم {log.waist_cm ? `· خصر ${log.waist_cm}` : ''}</Text>
          ))}
        </Card>
      )}
      <Field label="الوزن كجم" value={weight} onChangeText={setWeight} keyboardType="decimal-pad" />
      <Field label="محيط الخصر اختياري" value={waist} onChangeText={setWaist} keyboardType="decimal-pad" />
      <Button label="حفظ الوزن" onPress={save} />
      <Button label="سجل مشي 30 دقيقة" tone="ghost" onPress={activity} />
      {note ? <Text style={styles.note}>{note}</Text> : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 16 },
  hello: { fontSize: 26, fontWeight: '800', color: colors.ink, textAlign: 'right' },
  avatar: { width: 48, height: 48, borderRadius: 24, backgroundColor: colors.purple, alignItems: 'center', justifyContent: 'center' },
  avatarText: { color: '#fff', fontSize: 18, fontWeight: '800' },
  section: { fontSize: 18, fontWeight: '800', color: colors.ink, textAlign: 'right', marginBottom: 8 },
  previewFill: { width: '100%', height: '100%' },
  big: { fontSize: 42, fontWeight: '800', color: colors.purple, textAlign: 'right' },
  note: { color: colors.muted, textAlign: 'right', marginTop: 4, lineHeight: 20 },
  meal: { fontSize: 16, fontWeight: '800', color: colors.ink, textAlign: 'right' },
  kcal: { marginTop: 8, color: colors.purple, fontWeight: '800', textAlign: 'right' },
  choice: {
    borderWidth: 1,
    borderColor: colors.line,
    backgroundColor: colors.card,
    borderRadius: 16,
    padding: 12,
    marginBottom: 8,
  },
  choiceOn: { borderColor: colors.purple, backgroundColor: colors.purpleSoft },
  track: { height: 8, backgroundColor: '#EFEAF8', borderRadius: 99, marginTop: 6, overflow: 'hidden' },
  fill: { height: 8, backgroundColor: colors.purple, borderRadius: 99 },
  ringRow: { flexDirection: 'row', alignItems: 'center', gap: 16 },
  ring: { width: 132, height: 132, alignItems: 'center', justifyContent: 'center' },
  ringArc: {
    position: 'absolute',
    width: 132,
    height: 132,
    borderRadius: 66,
    borderWidth: 10,
    borderColor: '#EFEAF8',
    transform: [{ rotate: '-45deg' }],
  },
  ringHole: { width: 96, height: 96, borderRadius: 48, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center' },
  ringValue: { fontSize: 26, fontWeight: '800', color: colors.ink },
  ringCaption: { fontSize: 11, color: colors.muted, textAlign: 'center' },
  stat: { backgroundColor: colors.bg, borderRadius: 16, padding: 10 },
  statValue: { fontSize: 20, fontWeight: '800', color: colors.ink, textAlign: 'right' },
  macroLine: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  macroValue: { color: colors.ink, fontWeight: '800' },
  macroBig: { fontSize: 22, fontWeight: '800', color: colors.ink },
  macroLabel: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  mealGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  mealTile: { width: '48%', backgroundColor: colors.card, borderRadius: 20, padding: 12, borderWidth: 1, borderColor: colors.line, marginBottom: 4 },
  scannerFrame: { height: 280, borderRadius: 28, backgroundColor: '#1C1428', overflow: 'hidden', alignItems: 'center', justifyContent: 'center', marginBottom: 12 },
  scannerHint: { color: '#fff', fontSize: 18, fontWeight: '700' },
  scannerBusy: { position: 'absolute', left: 0, right: 0, bottom: 0, padding: 12, backgroundColor: 'rgba(0,0,0,0.45)', alignItems: 'center' },
  scannerBusyText: { color: '#fff', marginTop: 6, textAlign: 'center' },
  pair: { flexDirection: 'row', gap: 10 },
  macroGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 8 },
  mini: { width: '48%', backgroundColor: colors.bg, borderRadius: 16, padding: 10, alignItems: 'center' },
  miniValue: { fontSize: 18, fontWeight: '800', color: colors.ink, textAlign: 'right' },
  confidence: { color: colors.green, fontWeight: '800' },
  bubble: { borderRadius: 18, padding: 12, marginBottom: 8 },
  bubbleUser: { backgroundColor: colors.purpleSoft },
  bubbleCoach: { backgroundColor: colors.card, borderWidth: 1, borderColor: colors.line },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginVertical: 8 },
  chip: { backgroundColor: colors.card, borderRadius: 18, paddingHorizontal: 12, paddingVertical: 8, borderWidth: 1, borderColor: colors.line },
  chipText: { color: colors.purple, fontWeight: '700', textAlign: 'right' },
  brandLock: { color: colors.purple, fontWeight: '800', fontSize: 18, textAlign: 'right' },
  price: { fontSize: 28, fontWeight: '800', color: colors.ink, textAlign: 'right', marginTop: 8 },
  chart: { flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', height: 120, marginTop: 12 },
  barCol: { alignItems: 'center', flex: 1 },
  bar: { width: 16, borderRadius: 8, backgroundColor: colors.purple },
  barLabel: { marginTop: 4, fontSize: 11, color: colors.muted },
});
