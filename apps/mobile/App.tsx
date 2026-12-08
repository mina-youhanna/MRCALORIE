import { useEffect, useState } from 'react';
import { I18nManager, Text, View } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { colors } from './src/api';
import { Logo } from './src/ui';
import { useSession } from './src/session';
import {
  AddMealScreen,
  AnalysisScreen,
  AuthScreen,
  CoachScreen,
  DiaryScreen,
  HomeScreen,
  OnboardingScreen,
  ProfileScreen,
  ScannerScreen,
  WeightScreen,
} from './src/screens';

I18nManager.allowRTL(true);

const queryClient = new QueryClient();
const Stack = createNativeStackNavigator();
const Tabs = createBottomTabNavigator();

function TabGlyph({ glyph, color, background }: { glyph: string; color: string; background: string }) {
  return (
    <View style={{ width: 34, height: 34, borderRadius: 17, backgroundColor: background, alignItems: 'center', justifyContent: 'center' }}>
      <Text style={{ color, fontSize: 16, fontWeight: '800' }}>{glyph}</Text>
    </View>
  );
}

function MainTabs() {
  return (
    <Tabs.Navigator
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.purple,
        tabBarInactiveTintColor: colors.muted,
        tabBarStyle: {
          backgroundColor: '#fff',
          borderTopColor: colors.line,
          height: 72,
          paddingBottom: 10,
          paddingTop: 8,
        },
        tabBarLabelStyle: { fontSize: 11, fontWeight: '700' },
      }}
    >
      <Tabs.Screen name="Home" component={HomeScreen} options={{ title: 'الرئيسية', tabBarIcon: ({ focused }) => <TabGlyph glyph="⌂" color={focused ? colors.purple : colors.muted} background={focused ? colors.purpleSoft : '#F3F0F8'} /> }} />
      <Tabs.Screen name="Diary" component={DiaryScreen} options={{ title: 'السجل', tabBarIcon: ({ focused }) => <TabGlyph glyph="☰" color={focused ? colors.green : colors.muted} background={focused ? colors.greenSoft : '#F3F0F8'} /> }} />
      <Tabs.Screen
        name="Scanner"
        component={ScannerScreen}
        options={{
          title: '',
          tabBarIcon: () => (
            <View style={{ width: 56, height: 56, borderRadius: 28, backgroundColor: colors.purple, marginTop: -28, alignItems: 'center', justifyContent: 'center', shadowColor: colors.purple, shadowOpacity: 0.35, shadowRadius: 10, shadowOffset: { width: 0, height: 6 } }}>
              <Text style={{ color: '#fff', fontSize: 32, lineHeight: 34, fontWeight: '500' }}>+</Text>
            </View>
          ),
        }}
      />
      <Tabs.Screen name="Coach" component={CoachScreen} options={{ title: 'المدرب', tabBarIcon: ({ focused }) => <TabGlyph glyph="✦" color={focused ? '#E11D78' : colors.muted} background={focused ? '#FDE7F3' : '#F3F0F8'} /> }} />
      <Tabs.Screen name="Profile" component={ProfileScreen} options={{ title: 'المزيد', tabBarIcon: ({ focused }) => <TabGlyph glyph="☺" color={focused ? '#D39A00' : colors.muted} background={focused ? '#FFF4D6' : '#F3F0F8'} /> }} />
    </Tabs.Navigator>
  );
}

function Root() {
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const [ready, setReady] = useState(useSession.persist.hasHydrated());

  useEffect(() => {
    const unsub = useSession.persist.onFinishHydration(() => setReady(true));
    setReady(useSession.persist.hasHydrated());
    return unsub;
  }, []);

  if (!ready) {
    return (
      <View style={{ flex: 1, backgroundColor: colors.bg, alignItems: 'center', justifyContent: 'center' }}>
        <Logo />
      </View>
    );
  }

  return (
    <Stack.Navigator screenOptions={{ headerTintColor: colors.ink, headerTitleAlign: 'center' }}>
      {!token ? (
        <Stack.Screen name="Auth" component={AuthScreen} options={{ headerShown: false }} />
      ) : !user?.onboarding_completed ? (
        <Stack.Screen name="Onboarding" component={OnboardingScreen} options={{ title: 'البداية' }} />
      ) : (
        <>
          <Stack.Screen name="Main" component={MainTabs} options={{ headerShown: false }} />
          <Stack.Screen name="Analysis" component={AnalysisScreen} options={{ title: 'نتيجة التحليل' }} />
          <Stack.Screen name="AddMeal" component={AddMealScreen} options={{ title: 'وجبة جديدة' }} />
          <Stack.Screen name="Weight" component={WeightScreen} options={{ title: 'تقارير التقدم' }} />
        </>
      )}
    </Stack.Navigator>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <QueryClientProvider client={queryClient}>
        <NavigationContainer>
          <View style={{ flex: 1, direction: 'rtl' }}>
            <Root />
          </View>
        </NavigationContainer>
        <StatusBar style="dark" />
      </QueryClientProvider>
    </SafeAreaProvider>
  );
}
