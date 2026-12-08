import AsyncStorage from '@react-native-async-storage/async-storage';
import { create } from 'zustand';
import { createJSONStorage, persist } from 'zustand/middleware';

export type User = {
  id: number;
  name: string;
  email: string;
  onboarding_completed: boolean;
  is_premium: boolean;
};

type Session = {
  token: string | null;
  user: User | null;
  setAuth: (token: string, user: User) => void;
  setUser: (user: User) => void;
  clear: () => void;
};

export const useSession = create<Session>()(
  persist(
    (set) => ({
      token: null,
      user: null,
      setAuth: (token, user) => set({ token, user }),
      setUser: (user) => set({ user }),
      clear: () => set({ token: null, user: null }),
    }),
    {
      name: 'mr-calorie-session',
      storage: createJSONStorage(() => AsyncStorage),
    },
  ),
);
