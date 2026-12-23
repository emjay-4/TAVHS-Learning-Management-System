"use client";

import { useParams } from "next/navigation";
import { LessonForm } from "@/components/LessonForm";
import { RequireRole } from "@/components/RequireRole";
import { Alert, PageHeader, Spinner } from "@/components/ui";
import type { Lesson } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function EditLessonPage() {
  const id = Number(useParams<{ id: string }>().id) || 0;
  const { data, error } = useData<{ lesson: Lesson }>(`lessons/${id}`);

  return (
    <RequireRole roles={["TEACHER"]}>
      <div className="mx-auto max-w-2xl">
        <PageHeader title="Edit lesson" />
        {error ? (
          <Alert>{error}</Alert>
        ) : !data ? (
          <Spinner />
        ) : data.lesson.deleted_at ? (
          <Alert>This lesson was deleted and can no longer be edited.</Alert>
        ) : (
          <LessonForm lesson={data.lesson} />
        )}
      </div>
    </RequireRole>
  );
}
