import { apiGet, apiPost } from './client';
import type {
  Flashcard,
  RouletteHistoryItem,
  Semester,
  Subject,
  Topic,
} from '../types';

type ListResponse<T> = {
  success: true;
  data: T[];
};

export async function getDashboard() {
  return apiGet<{
    success: true;
    stats: Record<string, number>;
    history: RouletteHistoryItem[];
  }>('/api/dashboard.php');
}

export async function getSemesters() {
  return apiGet<ListResponse<Semester>>('/api/semesters.php?action=list');
}

export async function createSemester(semesterName: string) {
  return apiPost('/api/semesters.php?action=create', { semester_name: semesterName });
}

export async function deleteSemester(id: number) {
  return apiPost('/api/semesters.php?action=delete', { id });
}

export async function getSubjects(semesterId?: number) {
  const path = semesterId
    ? `/api/subjects.php?action=list&semester_id=${semesterId}`
    : '/api/subjects.php?action=list';
  return apiGet<ListResponse<Subject>>(path);
}

export async function createSubject(semesterId: number, subjectName: string) {
  return apiPost('/api/subjects.php?action=create', {
    semester_id: semesterId,
    subject_name: subjectName,
  });
}

export async function deleteSubject(id: number) {
  return apiPost('/api/subjects.php?action=delete', { id });
}

export async function getTopics(subjectId?: number) {
  const path = subjectId
    ? `/api/topics.php?action=list&subject_id=${subjectId}`
    : '/api/topics.php?action=list';
  return apiGet<ListResponse<Topic>>(path);
}

export async function createTopic(subjectId: number, topicName: string) {
  return apiPost('/api/topics.php?action=create', {
    subject_id: subjectId,
    topic_name: topicName,
  });
}

export async function deleteTopic(id: number) {
  return apiPost('/api/topics.php?action=delete', { id });
}

export async function getFlashcards(subjectId: number) {
  return apiGet<ListResponse<Flashcard>>(`/api/flashcards.php?action=list&subject_id=${subjectId}`);
}

export async function createFlashcard(subjectId: number, question: string, answer: string) {
  return apiPost('/api/flashcards.php?action=create', {
    subject_id: subjectId,
    question,
    answer,
  });
}

export async function deleteFlashcard(id: number) {
  return apiPost('/api/flashcards.php?action=delete', { id });
}

export async function addRouletteHistory(topicName: string, subjectName: string, semesterName: string) {
  return apiPost('/api/roulette.php', {
    topic_name: topicName,
    subject_name: subjectName,
    semester_name: semesterName,
  });
}

export async function getHistory() {
  return apiGet<{ success: true; data: RouletteHistoryItem[]; total: number }>(
    '/api/history.php?action=list&limit=100'
  );
}

export async function clearHistory() {
  return apiPost('/api/history.php?action=clear');
}
