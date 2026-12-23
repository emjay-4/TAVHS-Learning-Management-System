import type { Role } from "./types";

export const roleLabel: Record<Role, string> = {
  STUDENT: "Student",
  TEACHER: "Teacher",
  HEAD_TEACHER: "Head Teacher",
  PRINCIPAL: "Principal",
};

export function formatDate(value: string) {
  return new Date(value).toLocaleDateString("en-PH", { month: "short", day: "numeric", year: "numeric" });
}

export function formatSize(bytes: number) {
  return bytes >= 1024 * 1024
    ? `${(bytes / 1024 / 1024).toFixed(1)} MB`
    : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export function formatDateTime(value: string) {
  return new Date(value).toLocaleString("en-PH", {
    month: "short", day: "numeric", year: "numeric", hour: "numeric", minute: "2-digit",
  });
}

export const componentLabel = {
  WRITTEN_WORKS: "Written Works",
  PERFORMANCE_TASKS: "Performance Tasks",
  TRIMESTRAL_ASSESSMENT: "Trimestral Assessment",
};

export const components = Object.keys(componentLabel) as (keyof typeof componentLabel)[];

/** Quizzes count as one of these; performance tasks are entered in the class record. */
export const quizComponents = ["WRITTEN_WORKS", "TRIMESTRAL_ASSESSMENT"] as const;

export const questionTypeLabel = {
  MULTIPLE_CHOICE: "Multiple choice",
  TRUE_FALSE: "True or false",
  IDENTIFICATION: "Identification",
  ESSAY: "Essay",
};
