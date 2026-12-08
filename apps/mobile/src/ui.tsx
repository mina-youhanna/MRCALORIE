import { Image, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import type { ReactNode } from 'react';
import { colors } from './api';

export function Logo({ size = 96, wordmark = true }: { size?: number; wordmark?: boolean }) {
  return (
    <View style={styles.brand}>
      <View style={styles.mark}>
        <Image source={require('../assets/icon.png')} style={{ width: size, height: size, borderRadius: size * 0.28 }} />
      </View>
      {wordmark ? (
        <>
          <Text style={styles.brandEn}>MRCALORIE</Text>
          <Text style={styles.brandName}>مستر كالوري</Text>
          <Text style={styles.brandTag}>أكل صحي · حياة أفضل</Text>
        </>
      ) : null}
    </View>
  );
}

export function IconBadge({
  glyph,
  background,
  color,
  size = 40,
}: {
  glyph: string;
  background: string;
  color: string;
  size?: number;
}) {
  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: background,
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      <Text style={{ color, fontSize: size * 0.46, fontWeight: '800', lineHeight: size * 0.56 }}>{glyph}</Text>
    </View>
  );
}

export function ScreenTitle({ title, subtitle }: { title: string; subtitle?: string }) {
  return (
    <View style={{ marginBottom: 16 }}>
      <Text style={styles.title}>{title}</Text>
      {subtitle ? <Text style={styles.subtitle}>{subtitle}</Text> : null}
    </View>
  );
}

export function Field({
  label,
  value,
  onChangeText,
  secureTextEntry,
  keyboardType,
  placeholder,
  ltr,
}: {
  label: string;
  value: string;
  onChangeText: (value: string) => void;
  secureTextEntry?: boolean;
  keyboardType?: 'default' | 'email-address' | 'numeric' | 'decimal-pad';
  placeholder?: string;
  ltr?: boolean;
}) {
  return (
    <View style={{ marginBottom: 12 }}>
      <Text style={styles.label}>{label}</Text>
      <TextInput
        value={value}
        onChangeText={onChangeText}
        secureTextEntry={secureTextEntry}
        keyboardType={keyboardType}
        placeholder={placeholder}
        placeholderTextColor={colors.muted}
        autoCapitalize={ltr ? 'none' : 'sentences'}
        style={[styles.input, ltr && styles.inputLtr]}
      />
    </View>
  );
}

export function Button({
  label,
  onPress,
  tone = 'primary',
  disabled,
  icon,
}: {
  label: string;
  onPress: () => void;
  tone?: 'primary' | 'ghost' | 'danger';
  disabled?: boolean;
  icon?: ReactNode;
}) {
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled}
      accessibilityRole="button"
      style={[
        styles.button,
        tone === 'ghost' && styles.ghost,
        tone === 'danger' && styles.danger,
        disabled && { opacity: 0.5 },
      ]}
    >
      <View style={styles.buttonRow}>
        {icon}
        <Text style={[styles.buttonText, tone === 'ghost' && { color: colors.purple }]}>{label}</Text>
      </View>
    </Pressable>
  );
}

export function Card({ children }: { children: React.ReactNode }) {
  return <View style={styles.card}>{children}</View>;
}

export function ErrorText({ message }: { message: string }) {
  if (!message) return null;
  return (
    <View style={styles.errorBox}>
      <Text style={styles.error}>{message}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  brand: { alignItems: 'center', marginBottom: 22 },
  mark: {
    padding: 8,
    borderRadius: 36,
    backgroundColor: colors.card,
    shadowColor: colors.purple,
    shadowOpacity: 0.18,
    shadowRadius: 18,
    shadowOffset: { width: 0, height: 8 },
  },
  brandEn: { marginTop: 16, fontSize: 28, fontWeight: '800', letterSpacing: 1.2, color: colors.ink },
  brandName: { marginTop: 2, fontSize: 18, fontWeight: '700', color: colors.purple },
  brandTag: { marginTop: 6, color: colors.muted, fontSize: 15, textAlign: 'center' },
  title: { fontSize: 26, fontWeight: '800', color: colors.ink, textAlign: 'right' },
  subtitle: { marginTop: 6, color: colors.muted, fontSize: 15, lineHeight: 22, textAlign: 'right' },
  label: { marginBottom: 6, color: colors.ink, textAlign: 'right', fontWeight: '700' },
  input: {
    backgroundColor: colors.card,
    borderWidth: 1,
    borderColor: colors.line,
    borderRadius: 18,
    paddingHorizontal: 16,
    paddingVertical: 14,
    fontSize: 16,
    textAlign: 'right',
    color: colors.ink,
  },
  inputLtr: { textAlign: 'left', writingDirection: 'ltr' },
  button: {
    backgroundColor: colors.purple,
    borderRadius: 28,
    paddingVertical: 16,
    alignItems: 'center',
    marginTop: 8,
  },
  ghost: { backgroundColor: colors.card, borderWidth: 1, borderColor: colors.line },
  danger: { backgroundColor: colors.clay },
  buttonRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 },
  buttonText: { color: '#fff', fontSize: 16, fontWeight: '800' },
  card: {
    backgroundColor: colors.card,
    borderRadius: 24,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: colors.line,
    shadowColor: '#2A1848',
    shadowOpacity: 0.06,
    shadowRadius: 16,
    shadowOffset: { width: 0, height: 6 },
  },
  errorBox: { backgroundColor: '#FDE8EE', borderRadius: 14, padding: 10, marginBottom: 8 },
  error: { color: colors.clay, textAlign: 'right', fontWeight: '600' },
});
