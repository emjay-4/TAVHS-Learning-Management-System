"use client";

import { Search } from "lucide-react";
import { useState } from "react";
import { query } from "@/lib/api";
import type { Quiz, QuizStatus } from "@/lib/types";
import { useData } from "@/lib/useData";
import { QuizRow, statusLabel } from "./QuizInfo";
import { Alert, Card, EmptyState, Input, Select, Spinner } from "./ui";

export function QuizList({ statuses, initial = "" }: { statuses: QuizStatus[]; initial?: QuizStatus | "" }) {
  const [q, setQ] = useState("");
  const [status, setStatus] = useState<string>(initial);
  const { data, error } = useData<{ quizzes: Quiz[] }>(`quizzes${query({ q, status })}`);

  return (
    <>
      <div className="mb-4 flex flex-wrap gap-3">
        <div className="relative min-w-56 flex-1">
          <Search className="absolute left-3 top-3 size-4 text-slate-400" />
          <Input aria-label="Search by title" placeholder="Search by title" className="pl-9" value={q} onChange={(e) => setQ(e.target.value)} />
        </div>
        <Select aria-label="Status" className="w-auto" value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">All statuses</option>
          {statuses.map((s) => (
            <option key={s} value={s}>
              {statusLabel(s)}
            </option>
          ))}
        </Select>
      </div>
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <Card>
          {data.quizzes.length === 0 ? (
            <EmptyState title="No quizzes here" />
          ) : (
            <ul className="divide-y divide-slate-100">
              {data.quizzes.map((quiz) => (
                <QuizRow key={quiz.quiz_id} quiz={quiz} href={`/quizzes/${quiz.quiz_id}`} />
              ))}
            </ul>
          )}
        </Card>
      )}
    </>
  );
}
