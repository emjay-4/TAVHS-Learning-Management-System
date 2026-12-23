"use client";

import { QuizList } from "@/components/QuizList";
import { RequireRole } from "@/components/RequireRole";
import { PageHeader } from "@/components/ui";
import { useUser } from "@/lib/auth";

export default function QuizReviewPage() {
  const user = useUser();
  return (
    <RequireRole roles={["HEAD_TEACHER"]}>
      <PageHeader title="Quiz Review" subtitle={user.subject_name ?? "No subject assigned yet"} />
      <QuizList initial="FOR_REVIEW" statuses={["FOR_REVIEW", "REVISION_REQUESTED", "REJECTED", "APPROVED", "PUBLISHED", "CLOSED"]} />
    </RequireRole>
  );
}
