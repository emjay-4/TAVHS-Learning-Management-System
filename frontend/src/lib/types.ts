export type Role = "STUDENT" | "TEACHER" | "HEAD_TEACHER" | "PRINCIPAL";

export type User = {
  user_id: number;
  email: string;
  role: Role;
  first_name: string;
  middle_name: string | null;
  last_name: string;
  full_name: string;
  lrn?: string;
  section_id?: number;
  section_name?: string;
  grade_level_id?: number;
  grade_level?: string;
  section_outdated?: boolean;
  subject_id?: number | null;
  subject_name?: string | null;
};

export type Lesson = {
  lesson_id: number;
  title: string;
  description: string | null;
  module_number: number | null;
  trimester_id: number;
  trimester: string;
  trimester_order: number;
  school_year_id: number | null;
  school_year: string | null;
  subject_grade_level_id: number;
  subject_id: number;
  subject: string;
  grade_level_id: number;
  grade_level: string;
  teacher_id: number;
  teacher: string;
  file_name: string;
  file_size: number;
  created_at: string;
  updated_at: string;
  deleted_at?: string | null;
  open_comments?: number;
  total_comments?: number;
};

export type Comment = {
  comment_id: number;
  lesson_id: number;
  message: string;
  status: "OPEN" | "RESOLVED";
  resolved_at: string | null;
  created_at: string;
  author: string;
  author_role: Role;
  lesson_title?: string;
  lesson_deleted?: boolean;
  subject?: string;
  grade_level?: string;
};

export type Registration = {
  grade_levels: { grade_level_id: number; name: string }[];
  sections: { section_id: number; grade_level_id: number; section_name: string }[];
};

export type Lookups = Registration & {
  school_years: { school_year_id: number; name: string }[];
  trimesters: { trimester_id: number; name: string }[];
  subject_grade_levels: {
    subject_grade_level_id: number;
    subject_id: number;
    subject: string;
    grade_level_id: number;
    grade_level: string;
  }[];
};

// Quizzes

export type QuizStatus =
  | "DRAFT" | "FOR_REVIEW" | "REVISION_REQUESTED" | "REJECTED" | "APPROVED" | "PUBLISHED" | "CLOSED";

/** Performance tasks are never quizzes. */
export type QuizComponent = "WRITTEN_WORKS" | "TRIMESTRAL_ASSESSMENT";

export type QuestionType = "MULTIPLE_CHOICE" | "TRUE_FALSE" | "IDENTIFICATION" | "ESSAY";

export type Quiz = {
  quiz_id: number;
  type: "QUIZ" | "EXAM";
  component: QuizComponent;
  title: string;
  instructions: string | null;
  time_limit_minutes: number;
  max_attempts: number;
  opens_at: string;
  closes_at: string;
  status: QuizStatus;
  trimester_id: number;
  trimester: string;
  subject_grade_level_id: number;
  subject: string;
  grade_level: string;
  sections: { section_id: number; section_name: string }[];
  teacher: string;
  question_count: number;
  total_points: number;
};

export type Choice = { choice_id?: number; choice_text: string; is_correct?: boolean };

export type Question = {
  question_id?: number;
  type: QuestionType;
  question_text: string;
  points: number;
  answer_text?: string | null;
  choices: Choice[];
};

export type QuizComment = {
  comment_id: number;
  action: "COMMENT" | "APPROVED" | "REJECTED" | "REVISION_REQUESTED";
  message: string | null;
  created_at: string;
  author: string;
  author_role: Role;
};

export type QuizDetail = {
  quiz: Quiz & { revision: number; show_answer_key: boolean };
  questions: Question[];
  comments: QuizComment[];
  started?: boolean;
  released?: boolean;
};

export type Load = {
  subject_grade_level_id: number;
  subject: string;
  grade_level: string;
  sections: { section_id: number; section_name: string }[];
};

// Grades

export type Component = "WRITTEN_WORKS" | "PERFORMANCE_TASKS" | "TRIMESTRAL_ASSESSMENT";

export type Weights = { written_works: number; performance_tasks: number; trimestral_assessment: number };

export type ComponentScore = {
  total: number;
  max: number;
  percentage: number | null;
  weight: number | null;
  weighted: number | null;
};

export type Column = {
  key: string;
  source: "quiz" | "item";
  id: number;
  component: Component;
  title: string;
  max_score: number;
};

export type Cell = { score: number | null; excused: boolean; missing: boolean; corrected: boolean };

export type RecordRow = {
  student_id: number;
  name: string;
  cells: Record<string, Cell>;
  components: Record<Component, ComponentScore>;
  initial_grade: number | null;
  final_grade: number | null;
  remark: string | null;
};

export type ClassRecord = {
  record: {
    class_record_id: number;
    subject: string;
    grade_level: string;
    section: string;
    trimester: string;
    published_at: string | null;
  };
  weights: Weights | null;
  columns: Column[];
  students: RecordRow[];
  blocker: string | null;
  outdated: number;
  changes: {
    change_id: number;
    student: string;
    old_initial: number;
    new_initial: number;
    old_final: number;
    new_final: number;
    reason: string;
    changed_by: string;
    changed_at: string;
  }[];
};

export type TeacherClass = {
  teacher_subject_id: number;
  subject_grade_level_id: number;
  subject: string;
  grade_level: string;
  section: string;
  trimesters: {
    trimester_id: number;
    name: string;
    class_record_id: number | null;
    published_at: string | null;
    published_grades: number;
  }[];
};
