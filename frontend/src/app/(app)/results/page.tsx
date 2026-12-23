"use client";

import { QuizRow } from "@/components/QuizInfo";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Card, EmptyState, PageHeader, Spinner } from "@/components/ui";
import { useUser } from "@/lib/auth";
import type { Quiz } from "@/lib/types";
import { useData } from "@/lib/useData";

type Row = Quiz & {
  released: boolean;
  score?: number | null;
  max_score?: number | null;
  students?: number;
  unchecked?: number;
};

export default function ResultsPage() {
  return (
    <RequireRole roles={["TEACHER", "STUDENT"]}>
      <List />
    </RequireRole>
  );
}

function List() {
  const student = useUser().role === "STUDENT";
  const { data, error } = useData<{ results: Row[] }>("results");

  const badge = (r: Row) => {
    if (student) {
      return r.released ? <Badge tone="green">{r.score} / {r.max_score}</Badge> : <Badge>Waiting for release</Badge>;
    }
    if (r.released) return <Badge tone="green">Released</Badge>;
    return r.unchecked ? <Badge tone="amber">{r.unchecked} to check</Badge> : <Badge>Not released</Badge>;
  };

  return (
    <>
      <PageHeader title="Quiz Results" />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <Card>
          {data.results.length === 0 ? (
            <EmptyState title="No results yet" />
          ) : (
            <ul className="divide-y divide-slate-100">
              {data.results.map((r) => (
                <QuizRow
                  key={r.quiz_id}
                  quiz={r}
                  href={student && !r.released ? "/results" : `/results/${r.quiz_id}`}
                  badge={badge(r)}
                >
                  {!student && <p className="mt-1 text-xs text-slate-500">{r.students} students took it</p>}
                </QuizRow>
              ))}
            </ul>
          )}
        </Card>
      )}
    </>
  );
}
