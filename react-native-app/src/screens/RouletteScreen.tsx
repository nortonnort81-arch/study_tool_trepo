import { useCallback, useMemo, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { addRouletteHistory, getSubjects, getTopics } from '../api/study';
import { commonStyles } from '../styles';
import type { Subject, Topic } from '../types';

export function RouletteScreen() {
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [selectedSubjectId, setSelectedSubjectId] = useState<number>(0);
  const [topics, setTopics] = useState<Topic[]>([]);
  const [picked, setPicked] = useState<Topic | null>(null);

  const selectedSubject = useMemo(
    () => subjects.find((subject) => subject.id === selectedSubjectId) ?? null,
    [subjects, selectedSubjectId]
  );

  const load = useCallback(async () => {
    try {
      const subjectResult = await getSubjects();
      setSubjects(subjectResult.data);
      if (!selectedSubjectId && subjectResult.data.length > 0) {
        setSelectedSubjectId(subjectResult.data[0].id);
        const topicsResult = await getTopics(subjectResult.data[0].id);
        setTopics(topicsResult.data);
      } else if (selectedSubjectId) {
        const topicsResult = await getTopics(selectedSubjectId);
        setTopics(topicsResult.data);
      }
    } catch (error) {
      Alert.alert('Failed to load roulette data', error instanceof Error ? error.message : 'Unknown error');
    }
  }, [selectedSubjectId]);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  const onSelectSubject = async (subjectId: number) => {
    setSelectedSubjectId(subjectId);
    setPicked(null);
    try {
      const topicsResult = await getTopics(subjectId);
      setTopics(topicsResult.data);
    } catch (error) {
      Alert.alert('Failed to load topics', error instanceof Error ? error.message : 'Unknown error');
    }
  };

  const spin = async () => {
    if (topics.length < 2) {
      Alert.alert('Need more topics', 'Add at least 2 topics for this subject.');
      return;
    }
    const index = Math.floor(Math.random() * topics.length);
    const winner = topics[index];
    setPicked(winner);
    try {
      await addRouletteHistory(
        winner.topic_name,
        selectedSubject?.subject_name ?? '',
        selectedSubject?.semester_name ?? ''
      );
    } catch {
      // Non-critical for UX.
    }
  };

  return (
    <ScrollView contentContainerStyle={commonStyles.screen}>
      <View style={commonStyles.card}>
        <Text style={commonStyles.title}>Roulette Study</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          <View style={commonStyles.row}>
            {subjects.map((subject) => (
              <Pressable
                key={subject.id}
                style={commonStyles.button}
                onPress={() => void onSelectSubject(subject.id)}
              >
                <Text style={commonStyles.buttonText}>{subject.subject_name}</Text>
              </Pressable>
            ))}
          </View>
        </ScrollView>
        <Text style={commonStyles.subtitle}>
          {topics.length} topic{topics.length === 1 ? '' : 's'} loaded
        </Text>
        <Pressable style={commonStyles.button} onPress={() => void spin()}>
          <Text style={commonStyles.buttonText}>Spin</Text>
        </Pressable>
        {picked && (
          <View style={commonStyles.listItem}>
            <Text style={{ fontSize: 13 }}>Selected Topic</Text>
            <Text style={commonStyles.listItemTitle}>{picked.topic_name}</Text>
          </View>
        )}
      </View>
    </ScrollView>
  );
}
