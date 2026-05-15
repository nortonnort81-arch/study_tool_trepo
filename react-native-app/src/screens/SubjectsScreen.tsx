import { useCallback, useMemo, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { createSubject, deleteSubject, getSemesters, getSubjects } from '../api/study';
import { commonStyles, colors } from '../styles';
import type { Semester, Subject } from '../types';

export function SubjectsScreen() {
  const [semesters, setSemesters] = useState<Semester[]>([]);
  const [selectedSemesterId, setSelectedSemesterId] = useState<number>(0);
  const [name, setName] = useState('');
  const [items, setItems] = useState<Subject[]>([]);

  const selectedSemester = useMemo(
    () => semesters.find((s) => s.id === selectedSemesterId) ?? null,
    [semesters, selectedSemesterId]
  );

  const load = useCallback(async () => {
    try {
      const [semesterResult, subjectResult] = await Promise.all([getSemesters(), getSubjects()]);
      setSemesters(semesterResult.data);
      setItems(subjectResult.data);
      if (!selectedSemesterId && semesterResult.data.length > 0) {
        setSelectedSemesterId(semesterResult.data[0].id);
      }
    } catch (error) {
      Alert.alert('Failed to load subjects', error instanceof Error ? error.message : 'Unknown error');
    }
  }, [selectedSemesterId]);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  const onCreate = async () => {
    if (!selectedSemesterId) {
      Alert.alert('Select semester', 'Please create/select a semester first.');
      return;
    }
    if (!name.trim()) return;
    try {
      await createSubject(selectedSemesterId, name.trim());
      setName('');
      await load();
    } catch (error) {
      Alert.alert('Create failed', error instanceof Error ? error.message : 'Unknown error');
    }
  };

  const onDelete = (id: number) => {
    Alert.alert('Delete subject?', 'Topics and flashcards under this subject will be removed.', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: () =>
          void (async () => {
            try {
              await deleteSubject(id);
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
        <Text style={commonStyles.title}>Subjects</Text>
        <Text style={commonStyles.subtitle}>Selected semester: {selectedSemester?.semester_name ?? 'None'}</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          <View style={commonStyles.row}>
            {semesters.map((semester) => (
              <Pressable
                key={semester.id}
                onPress={() => setSelectedSemesterId(semester.id)}
                style={[
                  commonStyles.button,
                  {
                    backgroundColor: selectedSemesterId === semester.id ? colors.primary : '#64748b',
                  },
                ]}
              >
                <Text style={commonStyles.buttonText}>{semester.semester_name}</Text>
              </Pressable>
            ))}
          </View>
        </ScrollView>
        <TextInput value={name} onChangeText={setName} placeholder="New subject name" style={commonStyles.input} />
        <Pressable style={commonStyles.button} onPress={() => void onCreate()}>
          <Text style={commonStyles.buttonText}>Add Subject</Text>
        </Pressable>
      </View>

      {items.map((item) => (
        <View key={item.id} style={commonStyles.listItem}>
          <Text style={commonStyles.listItemTitle}>{item.subject_name}</Text>
          <Text style={commonStyles.listItemMeta}>
            {item.semester_name ?? ''} - {item.topic_count} topics - {item.flashcard_count} flashcards
          </Text>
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
