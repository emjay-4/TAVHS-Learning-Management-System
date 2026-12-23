"use client";

import { LessonForm } from "@/components/LessonForm";
import { RequireRole } from "@/components/RequireRole";
import { PageHeader } from "@/components/ui";

export default function NewLessonPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <div className="mx-auto max-w-2xl">
        <PageHeader title="Add lesson" subtitle="Students can see it as soon as you post it." />
        <LessonForm />
      </div>
    </RequireRole>
  );
}
