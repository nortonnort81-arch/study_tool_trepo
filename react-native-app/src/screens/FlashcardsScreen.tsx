import { useCallback, useMemo, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { createFlashcard, deleteFlashcard, getFlashcards, getSubjects } from '../api/study';
import { commonStyles, colors } from '../styles';
import type { Flashcard, Subject } from '../types';

export function FlashcardsScreen() {
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [selectedSubjectId, setSelectedSubjectId] = useState<number>(0);
  const [cards, setCards] = useState<Flashcard[]>([]);
  const [question, setQuestion] = useState('');
  const [answer, setAnswer] = useState('');
  const [studyIndex, setStudyIndex] = useState(0);
  const [showAnswer, setShowAnswer] = useState(false);

  const selectedCard = useMemo(() => cards[studyIndex] ?? null, [cards, studyIndex]);

  const load = useCallback(async () => {
    try {
      const subjectResult = await getSubjects();
      setSubjects(subjectResult.data);

      const preferredSubject =
        selectedSubjectId || (subjectResult.data.length > 0 ? subjectResult.data[0].id : 0);
      setSelectedSubjectId(preferredSubject);

      if (preferredSubject) {
        const cardResult = await getFlashcards(preferredSubject);
        setCards(cardResult.data);
        setStudyIndex(0);
        setShowAnswer(false);
      } else {
        setCards([]);
      }
    } catch (error) {
      Alert.alert('Failed to load flashcards', error instanceof Error ? error.message : 'Unknown error');
    }
  }, [selectedSubjectId]);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load])
  );

  const reloadCards = useCallback(async () => {
    if (!selectedSubjectId) {
      setCards([]);
      return;
    }
    const cardResult = await getFlashcards(selectedSubjectId);
    setCards(cardResult.data);
    setStudyIndex(0);
    setShowAnswer(false);
  }, [selectedSubjectId]);

  const onCreate = async () => {
    if (!selectedSubjectId) {
      Alert.alert('Select subject', 'Create a subject first.');
      return;
    }
    if (!question.trim() || !answer.trim()) {
      Alert.alert('Missing fields', 'Question and answer are required.');
      return;
    }
    try {
      await createFlashcard(selectedSubjectId, question.trim(), answer.trim());
      setQuestion('');
      setAnswer('');
      await reloadCards();
    } catch (error) {
      Alert.alert('Create failed', error instanceof Error ? error.message : 'Unknown error');
    }
  };

  const onDelete = (id: number) => {
    Alert.alert('Delete flashcard?', undefined, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: () =>
          void (async () => {
            try {
              await deleteFlashcard(id);
              await reloadCards();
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
        <Text style={commonStyles.title}>Flashcards</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          <View style={commonStyles.row}>
            {subjects.map((subject) => (
              <Pressable
                key={subject.id}
                onPress={() => {
                  setSelectedSubjectId(subject.id);
                  void (async () => {
                    const result = await getFlashcards(subject.id);
                    setCards(result.data);
                    setStudyIndex(0);
                    setShowAnswer(false);
                  })();
                }}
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

        <TextInput value={question} onChangeText={setQuestion} placeholder="Question" style={commonStyles.input} />
        <TextInput value={answer} onChangeText={setAnswer} placeholder="Answer" style={commonStyles.input} />
        <Pressable style={commonStyles.button} onPress={() => void onCreate()}>
          <Text style={commonStyles.buttonText}>Add Flashcard</Text>
        </Pressable>
      </View>

      <View style={commonStyles.card}>
        <Text style={commonStyles.listItemTitle}>Study mode</Text>
        {selectedCard ? (
          <>
            <Text style={commonStyles.listItemMeta}>
              Card {studyIndex + 1} / {cards.length}
            </Text>
            <Pressable style={commonStyles.listItem} onPress={() => setShowAnswer((prev) => !prev)}>
              <Text style={{ fontSize: 14, color: colors.muted }}>Q</Text>
              <Text style={commonStyles.listItemTitle}>{selectedCard.question}</Text>
              {showAnswer && (
                <>
                  <Text style={{ fontSize: 14, color: colors.muted }}>A</Text>
                  <Text style={commonStyles.listItemMeta}>{selectedCard.answer}</Text>
                </>
              )}
            </Pressable>
            <View style={commonStyles.row}>
              <Pressable
                style={[commonStyles.button, { flex: 1 }]}
                onPress={() => {
                  setShowAnswer(false);
                  setStudyIndex((prev) => (prev - 1 + cards.length) % cards.length);
                }}
              >
                <Text style={commonStyles.buttonText}>Prev</Text>
              </Pressable>
              <Pressable
                style={[commonStyles.button, { flex: 1 }]}
                onPress={() => {
                  setShowAnswer(false);
                  setStudyIndex((prev) => (prev + 1) % cards.length);
                }}
              >
                <Text style={commonStyles.buttonText}>Next</Text>
              </Pressable>
            </View>
          </>
        ) : (
          <Text style={commonStyles.listItemMeta}>No cards yet.</Text>
        )}
      </View>

      {cards.map((card) => (
        <View key={card.id} style={commonStyles.listItem}>
          <Text style={commonStyles.listItemTitle}>{card.question}</Text>
          <Text style={commonStyles.listItemMeta}>{card.answer}</Text>
          <Pressable
            onPress={() => onDelete(card.id)}
            style={[commonStyles.button, { backgroundColor: colors.danger, marginTop: 4 }]}
          >
            <Text style={commonStyles.buttonText}>Delete</Text>
          </Pressable>
        </View>
      ))}
    </ScrollView>
  );
}
