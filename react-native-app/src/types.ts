export type User = {
  id: number;
  username: string;
  email: string;
  role: 'admin' | 'user';
  status: 'active' | 'suspended';
};

export type Semester = {
  id: number;
  semester_name: string;
  subject_count: number;
};

export type Subject = {
  id: number;
  subject_name: string;
  semester_id: number;
  semester_name?: string;
  topic_count: number;
  flashcard_count: number;
};

export type Topic = {
  id: number;
  topic_name: string;
  subject_id: number;
  subject_name?: string;
  semester_name?: string;
};

export type Flashcard = {
  id: number;
  question: string;
  answer: string;
  created_at?: string;
};

export type RouletteHistoryItem = {
  id: number;
  semester_name: string;
  subject_name: string;
  topic_name: string;
  selected_at: string;
};
