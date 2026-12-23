"use client";

import { ChevronDown } from "lucide-react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Card, EmptyState, PageHeader, Spinner } from "@/components/ui";
import { componentLabel, components, formatDate } from "@/lib/format";
import type { Component, ComponentScore } from "@/lib/types";
import { useData } from "@/lib/useData";

type Grade = {
  trimester_grade_id: number;
  school_year: string;
  trimester: string;
  subject: string;
  teacher: string;
  initial_grade: number;
  final_grade: number;
  remark: string;
  updated_at: string;
  breakdown: {
    components: Record<Component, ComponentScore>;
    items: { component: Component; title: string; max_score: number; score: number | null; excused: boolean }[];
  };
};

export default function Page() {
  return (
    <RequireRole roles={["STUDENT"]}>
      <MyGrades />
    </RequireRole>
  );
}

function MyGrades() {
  const { data, error } = useData<{ grades: Grade[] }>("my-grades");
  const groups = new Map<string, Grade[]>();
  for (const g of data?.grades ?? []) {
    const key = `${g.school_year} · ${g.trimester}`;
    groups.set(key, [...(groups.get(key) ?? []), g]);
  }

  return (
    <div className="mx-auto max-w-3xl">
      <PageHeader title="My Grades" />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : data.grades.length === 0 ? (
        <Card>
          <EmptyState title="No grades yet">Grades appear here after your teacher publishes them.</EmptyState>
        </Card>
      ) : (
        [...groups].map(([heading, grades]) => (
          <section key={heading} className="mb-8">
            <h2 className="mb-3 font-semibold">{heading}</h2>
            <div className="space-y-3">
              {grades.map((g) => <GradeCard key={g.trimester_grade_id} grade={g} />)}
            </div>
          </section>
        ))
      )}
    </div>
  );
}

function GradeCard({ grade }: { grade: Grade }) {
  return (
    <Card>
      <details className="group">
        <summary className="flex cursor-pointer list-none items-center gap-3 p-4">
          <ChevronDown className="size-4 shrink-0 text-slate-400 transition group-open:rotate-180" />
          <div className="min-w-0 flex-1">
            <p className="font-medium">{grade.subject}</p>
            <p className="text-sm text-slate-500">{grade.teacher} · updated {formatDate(grade.updated_at)}</p>
          </div>
          <p className="text-2xl font-semibold text-brand-800">{grade.final_grade}</p>
          <Badge tone={grade.remark === "Passed" ? "green" : "red"}>{grade.remark}</Badge>
        </summary>

        <div className="space-y-4 border-t border-slate-100 p-4 text-sm">
          {components.map((c) => {
            const part = grade.breakdown.components[c];
            return (
              <div key={c}>
                <div className="flex flex-wrap justify-between gap-2 font-medium">
                  <span>{componentLabel[c]} ({part.weight}%)</span>
                  <span>
                    {part.total} / {part.max} = {part.percentage ?? 0}% → {part.weighted}
                  </span>
                </div>
                <ul className="mt-1 text-slate-500">
                  {grade.breakdown.items.filter((i) => i.component === c).map((i, n) => (
                    <li key={n} className="flex justify-between gap-2">
                      <span className="truncate">{i.title}</span>
                      <span className="shrink-0">{i.excused ? "Excused" : `${i.score} / ${i.max_score}`}</span>
                    </li>
                  ))}
                </ul>
              </div>
            );
          })}
          <p className="border-t border-slate-100 pt-3 text-slate-600">
            Initial grade {grade.initial_grade} → final grade {grade.final_grade}
          </p>
        </div>
      </details>
    </Card>
  );
}
