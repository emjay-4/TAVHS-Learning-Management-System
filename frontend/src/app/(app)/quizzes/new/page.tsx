"use client";

import { QuizForm } from "@/components/QuizForm";
import { RequireRole } from "@/components/RequireRole";
import { PageHeader } from "@/components/ui";

export default function NewQuizPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <PageHeader title="New quiz" />
      <QuizForm />
    </RequireRole>
  );
}
