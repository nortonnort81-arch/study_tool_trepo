import { useCallback, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { clearHistory, getHistory } from '../api/study';
import { commonStyles, colors } from '../styles';
import type { RouletteHistoryItem } from '../types';

export function HistoryScreen() {
  const [items, setItems] = useState<RouletteHistoryItem[]>([]);

  const load = useCallback(async () => {
    try {
      const result = await getHistory();
      setItems(result.data);
    } catch (error) {
      Alert.alert('Failed to load history', error instanceof Error ? error.message : 'Unknown error');
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  const onClear = () => {
    Alert.alert('Clear all history?', undefined, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Clear',
        style: 'destructive',
        onPress: () =>
          void (async () => {
            try {
              await clearHistory();
              await load();
            } catch (error) {
              Alert.alert('Failed to clear', error instanceof Error ? error.message : 'Unknown error');
            }
          })(),
      },
    ]);
  };

  return (
    <ScrollView contentContainerStyle={commonStyles.screen}>
      <View style={commonStyles.card}>
        <Text style={commonStyles.title}>Study History</Text>
        <Pressable style={[commonStyles.button, { backgroundColor: colors.danger }]} onPress={onClear}>
          <Text style={commonStyles.buttonText}>Clear History</Text>
        </Pressable>
      </View>
      {items.map((item) => (
        <View key={item.id} style={commonStyles.listItem}>
          <Text style={commonStyles.listItemTitle}>{item.topic_name}</Text>
          <Text style={commonStyles.listItemMeta}>
            {item.semester_name} - {item.subject_name}
          </Text>
          <Text style={commonStyles.listItemMeta}>{new Date(item.selected_at).toLocaleString()}</Text>
        </View>
      ))}
      {!items.length && (
        <View style={commonStyles.card}>
          <Text style={commonStyles.listItemMeta}>No history yet.</Text>
        </View>
      )}
    </ScrollView>
  );
}
