"use client";

import { QuizRow } from "@/components/QuizInfo";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Card, EmptyState, PageHeader, Spinner } from "@/components/ui";
import type { Quiz } from "@/lib/types";
import { useData } from "@/lib/useData";

type Mine = Quiz & { attempts_used: number; running_attempt_id: number | null };

export default function MyQuizzesPage() {
  return (
    <RequireRole roles={["STUDENT"]}>
      <List />
    </RequireRole>
  );
}

function List() {
  const { data, error } = useData<{ quizzes: Mine[] }>("my-quizzes");

  return (
    <>
      <PageHeader title="My Quizzes" subtitle="Quizzes open right now for your section" />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <Card>
          {data.quizzes.length === 0 ? (
            <EmptyState title="No open quizzes">A quiz appears here when its opening time arrives.</EmptyState>
          ) : (
            <ul className="divide-y divide-slate-100">
              {data.quizzes.map((q) => (
                <QuizRow
                  key={q.quiz_id}
                  quiz={q}
                  href={`/my-quizzes/${q.quiz_id}`}
                  badge={
                    q.running_attempt_id ? <Badge tone="amber">In progress</Badge>
                      : q.attempts_used >= q.max_attempts ? <Badge>No attempts left</Badge>
                        : <Badge tone="green">{q.attempts_used ? "Can retake" : "Not taken"}</Badge>
                  }
                />
              ))}
            </ul>
          )}
        </Card>
      )}
    </>
  );
}
