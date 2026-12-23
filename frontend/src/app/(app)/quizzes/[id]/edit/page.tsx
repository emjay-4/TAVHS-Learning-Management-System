"use client";

import { useParams } from "next/navigation";
import { QuizForm } from "@/components/QuizForm";
import { RequireRole } from "@/components/RequireRole";
import { Alert, PageHeader, Spinner } from "@/components/ui";
import type { QuizDetail } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function EditQuizPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <Edit />
    </RequireRole>
  );
}

function Edit() {
  const { id } = useParams<{ id: string }>();
  const { data, error } = useData<QuizDetail>(`quizzes/${id}`);

  return (
    <>
      <PageHeader title="Edit quiz" />
      {error ? <Alert>{error}</Alert> : !data ? <Spinner /> : data.released ? (
        <Alert>Results were released, so this quiz can no longer be edited.</Alert>
      ) : (
        <QuizForm detail={data} />
      )}
    </>
  );
}
