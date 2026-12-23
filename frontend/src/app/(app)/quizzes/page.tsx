"use client";

import { Plus } from "lucide-react";
import Link from "next/link";
import { QuizList } from "@/components/QuizList";
import { RequireRole } from "@/components/RequireRole";
import { buttonClass, PageHeader } from "@/components/ui";

export default function QuizManagementPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <PageHeader
        title="Quiz Management"
        actions={
          <Link href="/quizzes/new" className={buttonClass()}>
            <Plus className="size-4" /> New quiz
          </Link>
        }
      />
      <QuizList statuses={["DRAFT", "FOR_REVIEW", "REVISION_REQUESTED", "REJECTED", "APPROVED", "PUBLISHED", "CLOSED"]} />
    </RequireRole>
  );
}
