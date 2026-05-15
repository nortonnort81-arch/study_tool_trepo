import { useState } from 'react';
import { Alert, Pressable, Text, TextInput, View } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useAuth } from '../context/AuthContext';
import { commonStyles } from '../styles';
import type { AuthStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<AuthStackParamList, 'Login'>;

export function LoginScreen({ navigation }: Props) {
  const { signIn } = useAuth();
  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async () => {
    if (!identifier.trim() || !password) {
      Alert.alert('Missing fields', 'Username/email and password are required.');
      return;
    }
    try {
      setSubmitting(true);
      await signIn(identifier.trim(), password);
    } catch (error) {
      Alert.alert('Login failed', error instanceof Error ? error.message : 'Unknown error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <View style={commonStyles.screen}>
      <View style={commonStyles.card}>
        <Text style={commonStyles.title}>Study Tool Mobile</Text>
        <Text style={commonStyles.subtitle}>Sign in to continue</Text>
        <TextInput
          value={identifier}
          onChangeText={setIdentifier}
          placeholder="Username or email"
          autoCapitalize="none"
          style={commonStyles.input}
        />
        <TextInput
          value={password}
          onChangeText={setPassword}
          placeholder="Password"
          secureTextEntry
          style={commonStyles.input}
        />
        <Pressable style={commonStyles.button} onPress={onSubmit} disabled={submitting}>
          <Text style={commonStyles.buttonText}>{submitting ? 'Signing in...' : 'Sign In'}</Text>
        </Pressable>
        <Pressable onPress={() => navigation.navigate('Register')}>
          <Text style={{ textAlign: 'center' }}>No account yet? Register</Text>
        </Pressable>
      </View>
    </View>
  );
}
