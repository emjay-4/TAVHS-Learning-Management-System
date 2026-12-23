"use client";

import { QuizList } from "@/components/QuizList";
import { RequireRole } from "@/components/RequireRole";
import { PageHeader } from "@/components/ui";

export default function QuizMonitoringPage() {
  return (
    <RequireRole roles={["PRINCIPAL"]}>
      <PageHeader title="Quiz Monitoring" subtitle="All submitted quizzes in the school" />
      <QuizList statuses={["FOR_REVIEW", "REVISION_REQUESTED", "REJECTED", "APPROVED", "PUBLISHED", "CLOSED"]} />
    </RequireRole>
  );
}
