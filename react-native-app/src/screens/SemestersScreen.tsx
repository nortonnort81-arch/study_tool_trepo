import { useCallback, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { createSemester, deleteSemester, getSemesters } from '../api/study';
import { commonStyles, colors } from '../styles';
import type { Semester } from '../types';

export function SemestersScreen() {
  const [name, setName] = useState('');
  const [items, setItems] = useState<Semester[]>([]);

  const load = useCallback(async () => {
    try {
      const result = await getSemesters();
      setItems(result.data);
    } catch (error) {
      Alert.alert('Failed to load semesters', error instanceof Error ? error.message : 'Unknown error');
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  const onCreate = async () => {
    if (!name.trim()) return;
    try {
      await createSemester(name.trim());
      setName('');
      await load();
    } catch (error) {
      Alert.alert('Create failed', error instanceof Error ? error.message : 'Unknown error');
    }
  };

  const onDelete = (id: number) => {
    Alert.alert('Delete semester?', 'This will also delete child subjects and topics.', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: () =>
          void (async () => {
            try {
              await deleteSemester(id);
              await load();
            } catch (error) {
              Alert.alert('Delete failed', error instanceof Error ? error.message : 'Unknown error');
            }
          })(),
      },
    ]);
  };

  return (
    <ScrollView contentContainerStyle={commonStyles.screen}>
      <View style={commonStyles.card}>
        <Text style={commonStyles.title}>Semesters</Text>
        <TextInput value={name} onChangeText={setName} placeholder="New semester name" style={commonStyles.input} />
        <Pressable style={commonStyles.button} onPress={() => void onCreate()}>
          <Text style={commonStyles.buttonText}>Add Semester</Text>
        </Pressable>
      </View>

      {items.map((item) => (
        <View key={item.id} style={commonStyles.listItem}>
          <Text style={commonStyles.listItemTitle}>{item.semester_name}</Text>
          <Text style={commonStyles.listItemMeta}>{item.subject_count} subjects</Text>
          <Pressable
            onPress={() => onDelete(item.id)}
            style={[commonStyles.button, { backgroundColor: colors.danger, marginTop: 4 }]}
          >
            <Text style={commonStyles.buttonText}>Delete</Text>
          </Pressable>
        </View>
      ))}
    </ScrollView>
  );
}
