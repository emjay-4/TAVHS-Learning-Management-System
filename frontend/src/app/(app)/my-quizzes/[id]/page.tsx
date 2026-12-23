"use client";

import { useParams, useRouter } from "next/navigation";
import { useState } from "react";
import { classLine, QuizFacts } from "@/components/QuizInfo";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, Card, PageHeader, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import type { Quiz } from "@/lib/types";
import { useData } from "@/lib/useData";

type Mine = Quiz & { attempts_used: number; running_attempt_id: number | null };

export default function StartQuizPage() {
  return (
    <RequireRole roles={["STUDENT"]}>
      <Start />
    </RequireRole>
  );
}

function Start() {
  const { id } = useParams<{ id: string }>();
  const router = useRouter();
  const { data, error } = useData<{ quiz: Mine }>(`my-quizzes/${id}`);
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState("");

  if (error) return <Alert>This quiz is not open for you.</Alert>;
  if (!data) return <Spinner />;
  const { quiz } = data;
  const left = quiz.max_attempts - quiz.attempts_used;

  async function start() {
    setBusy(true);
    setFailed("");
    try {
      const { attempt_id } = await api<{ attempt_id: number }>(`my-quizzes/${id}/start`, { method: "POST" });
      router.push(`/attempts/${attempt_id}`);
    } catch (err) {
      setFailed((err as ApiError).message);
      setBusy(false);
    }
  }

  return (
    <div className="mx-auto max-w-2xl">
      <PageHeader title={quiz.title} subtitle={`${classLine(quiz)} · ${quiz.teacher}`} />
      <Card className="space-y-4 p-5 sm:p-6">
        {failed && <Alert>{failed}</Alert>}
        <QuizFacts quiz={quiz} />
        <p className="whitespace-pre-line text-sm text-slate-700">{quiz.instructions ?? "No special instructions."}</p>
        <p className="text-sm text-slate-500">
          The timer starts when you press Start and keeps running if you leave the page. It also stops at the closing time.
        </p>
        {quiz.running_attempt_id ? (
          <Button onClick={() => router.push(`/attempts/${quiz.running_attempt_id}`)}>Continue your attempt</Button>
        ) : left > 0 ? (
          <Button loading={busy} onClick={start}>
            Start ({left} {left === 1 ? "attempt" : "attempts"} left)
          </Button>
        ) : (
          <Alert>You have used all your attempts.</Alert>
        )}
      </Card>
    </div>
  );
}
