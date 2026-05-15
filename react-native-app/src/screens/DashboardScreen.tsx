import { useCallback, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { getDashboard } from '../api/study';
import { useAuth } from '../context/AuthContext';
import { commonStyles, colors } from '../styles';
import type { RouletteHistoryItem } from '../types';

type DashboardData = {
  stats: Record<string, number>;
  history: RouletteHistoryItem[];
};

export function DashboardScreen() {
  const { user, signOut } = useAuth();
  const [data, setData] = useState<DashboardData | null>(null);

  const load = useCallback(async () => {
    try {
      const result = await getDashboard();
      setData({ stats: result.stats, history: result.history });
    } catch (error) {
      Alert.alert('Failed to load dashboard', error instanceof Error ? error.message : 'Unknown error');
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  return (
    <ScrollView contentContainerStyle={commonStyles.screen}>
      <View style={commonStyles.card}>
        <Text style={commonStyles.title}>Welcome, {user?.username}</Text>
        <Text style={commonStyles.subtitle}>Your study overview</Text>
        <View style={[commonStyles.row, { justifyContent: 'space-between', flexWrap: 'wrap' }]}>
          {['semesters', 'subjects', 'topics', 'flashcards'].map((key) => (
            <View key={key} style={{ width: '48%', marginTop: 8, padding: 10, borderWidth: 1, borderColor: colors.border, borderRadius: 8 }}>
              <Text style={{ fontSize: 13, color: colors.muted, textTransform: 'capitalize' }}>{key}</Text>
              <Text style={{ fontSize: 24, fontWeight: '700', color: colors.text }}>{data?.stats[key] ?? 0}</Text>
            </View>
          ))}
        </View>
      </View>

      <View style={commonStyles.card}>
        <Text style={commonStyles.listItemTitle}>Recent roulette history</Text>
        {(data?.history ?? []).map((item) => (
          <View key={item.id} style={{ paddingVertical: 6 }}>
            <Text style={{ fontWeight: '600' }}>{item.topic_name}</Text>
            <Text style={commonStyles.listItemMeta}>
              {item.semester_name} - {item.subject_name}
            </Text>
          </View>
        ))}
        {!data?.history.length && <Text style={commonStyles.listItemMeta}>No recent sessions.</Text>}
      </View>

      <Pressable style={[commonStyles.button, { backgroundColor: colors.danger }]} onPress={() => void signOut()}>
        <Text style={commonStyles.buttonText}>Sign Out</Text>
      </Pressable>
    </ScrollView>
  );
}
