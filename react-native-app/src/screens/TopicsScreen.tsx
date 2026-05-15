import { useCallback, useMemo, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { createTopic, deleteTopic, getSubjects, getTopics } from '../api/study';
import { commonStyles, colors } from '../styles';
import type { Subject, Topic } from '../types';

export function TopicsScreen() {
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [selectedSubjectId, setSelectedSubjectId] = useState<number>(0);
  const [name, setName] = useState('');
  const [items, setItems] = useState<Topic[]>([]);
  const [search, setSearch] = useState('');

  const selectedSubject = useMemo(
    () => subjects.find((s) => s.id === selectedSubjectId) ?? null,
    [subjects, selectedSubjectId]
  );

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return items;
    return items.filter((t) => t.topic_name.toLowerCase().includes(q));
  }, [items, search]);

  const load = useCallback(async () => {
    try {
      const [subjectResult, topicResult] = await Promise.all([getSubjects(), getTopics(selectedSubjectId || undefined)]);
      setSubjects(subjectResult.data);
      setItems(topicResult.data);
    } catch (error) {
      Alert.alert('Failed to load topics', error instanceof Error ? error.message : 'Unknown error');
    }
  }, [selectedSubjectId]);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  const onCreate = async () => {
    if (!selectedSubjectId) {
      Alert.alert('Select subject', 'Choose a subject before adding topics.');
      return;
    }
    if (!name.trim()) return;
    try {
      await createTopic(selectedSubjectId, name.trim());
      setName('');
      await load();
    } catch (error) {
      Alert.alert('Create failed', error instanceof Error ? error.message : 'Unknown error');
    }
  };

  const onDelete = (id: number) => {
    Alert.alert('Delete topic?', undefined, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: () =>
          void (async () => {
            try {
              await deleteTopic(id);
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
        <Text style={commonStyles.title}>Topics</Text>
        <Text style={commonStyles.subtitle}>Filter by subject (optional)</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          <View style={commonStyles.row}>
            <Pressable
              onPress={() => setSelectedSubjectId(0)}
              style={[commonStyles.button, { backgroundColor: selectedSubjectId === 0 ? colors.primary : '#64748b' }]}
            >
              <Text style={commonStyles.buttonText}>All</Text>
            </Pressable>
            {subjects.map((subject) => (
              <Pressable
                key={subject.id}
                onPress={() => setSelectedSubjectId(subject.id)}
                style={[
                  commonStyles.button,
                  { backgroundColor: selectedSubjectId === subject.id ? colors.primary : '#64748b' },
                ]}
              >
                <Text style={commonStyles.buttonText}>{subject.subject_name}</Text>
              </Pressable>
            ))}
          </View>
        </ScrollView>

        <Text style={commonStyles.subtitle}>Selected: {selectedSubject?.subject_name ?? 'All subjects'}</Text>
        <TextInput value={name} onChangeText={setName} placeholder="New topic name" style={commonStyles.input} />
        <Pressable style={commonStyles.button} onPress={() => void onCreate()}>
          <Text style={commonStyles.buttonText}>Add Topic</Text>
        </Pressable>

        <TextInput value={search} onChangeText={setSearch} placeholder="Search topics..." style={commonStyles.input} />
      </View>

      {filtered.map((item) => (
        <View key={item.id} style={commonStyles.listItem}>
          <Text style={commonStyles.listItemTitle}>{item.topic_name}</Text>
          {!!item.subject_name && (
            <Text style={commonStyles.listItemMeta}>
              {item.semester_name} - {item.subject_name}
            </Text>
          )}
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
