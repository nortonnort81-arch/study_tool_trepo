import { useState } from 'react';
import { Alert, Pressable, Text, TextInput, View } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useAuth } from '../context/AuthContext';
import { commonStyles } from '../styles';
import type { AuthStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<AuthStackParamList, 'Register'>;

export function RegisterScreen({ navigation }: Props) {
  const { signUp } = useAuth();
  const [username, setUsername] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [password2, setPassword2] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async () => {
    try {
      setSubmitting(true);
      await signUp(username.trim(), email.trim(), password, password2);
      Alert.alert('Success', 'Account created. You can now sign in.');
      navigation.goBack();
    } catch (error) {
      Alert.alert('Registration failed', error instanceof Error ? error.message : 'Unknown error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <View style={commonStyles.screen}>
      <View style={commonStyles.card}>
        <Text style={commonStyles.title}>Create account</Text>
        <TextInput value={username} onChangeText={setUsername} placeholder="Username" style={commonStyles.input} />
        <TextInput
          value={email}
          onChangeText={setEmail}
          autoCapitalize="none"
          placeholder="Email"
          style={commonStyles.input}
        />
        <TextInput
          value={password}
          onChangeText={setPassword}
          secureTextEntry
          placeholder="Password"
          style={commonStyles.input}
        />
        <TextInput
          value={password2}
          onChangeText={setPassword2}
          secureTextEntry
          placeholder="Confirm password"
          style={commonStyles.input}
        />
        <Pressable style={commonStyles.button} onPress={onSubmit} disabled={submitting}>
          <Text style={commonStyles.buttonText}>{submitting ? 'Creating...' : 'Create account'}</Text>
        </Pressable>
      </View>
    </View>
  );
}
