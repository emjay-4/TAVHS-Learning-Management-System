"use client";

import { ChevronDown } from "lucide-react";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Card, EmptyState, Field, PageHeader, Select, Spinner } from "@/components/ui";
import { query } from "@/lib/api";
import type { Lookups } from "@/lib/types";
import { useData } from "@/lib/useData";

type Report = {
  summary: { grades: number; average: number | null; passed: number; failed: number };
  classes: {
    class_record_id: number;
    subject: string;
    grade_level: string;
    section: string;
    trimester: string;
    teacher: string;
    average: number;
    passed: number;
    failed: number;
    students: { student_id: number; name: string; initial_grade: number; final_grade: number; remark: string }[];
  }[];
};

export default function Page() {
  return (
    <RequireRole roles={["PRINCIPAL"]}>
      <Reports />
    </RequireRole>
  );
}

function Reports() {
  const [filters, setFilters] = useState({ grade_level_id: "", section_id: "", subject_id: "", trimester_id: "" });
  const lookups = useData<Lookups>("lookups");
  const { data, error } = useData<Report>(`reports${query(filters)}`);

  const set = (name: keyof typeof filters, value: string) =>
    // A section belongs to one grade level, so changing the grade level clears it.
    setFilters({ ...filters, [name]: value, ...(name === "grade_level_id" ? { section_id: "" } : {}) });

  const subjects = new Map(lookups.data?.subject_grade_levels.map((s) => [s.subject_id, s.subject]));
  const options: [keyof typeof filters, string, [number, string][]][] = [
    ["grade_level_id", "Grade level", lookups.data?.grade_levels.map((g) => [g.grade_level_id, g.name]) ?? []],
    ["section_id", "Section", lookups.data?.sections
      .filter((s) => !filters.grade_level_id || s.grade_level_id === Number(filters.grade_level_id))
      .map((s) => [s.section_id, s.section_name]) ?? []],
    ["subject_id", "Subject", [...subjects]],
    ["trimester_id", "Trimester", lookups.data?.trimesters.map((t) => [t.trimester_id, t.name]) ?? []],
  ];

  return (
    <>
      <PageHeader title="Grade Reports" subtitle="Published grades of this school year. View only." />

      <div className="mb-6 grid gap-3 sm:grid-cols-4">
        {options.map(([name, label, list]) => (
          <Field key={name} label={label}>
            <Select value={filters[name]} onChange={(e) => set(name, e.target.value)}>
              <option value="">All</option>
              {list.map(([value, text]) => <option key={value} value={value}>{text}</option>)}
            </Select>
          </Field>
        ))}
      </div>

      {(error || lookups.error) && <Alert>{error || lookups.error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <>
          <div className="mb-6 grid grid-cols-3 gap-4">
            {[
              ["Average", data.summary.average ?? "–"],
              ["Passing", data.summary.passed],
              ["Failing", data.summary.failed],
            ].map(([label, value]) => (
              <Card key={label} className="p-4">
                <p className="text-2xl font-semibold text-brand-800">{value}</p>
                <p className="text-sm text-slate-500">{label}</p>
              </Card>
            ))}
          </div>

          {data.classes.length === 0 ? (
            <Card><EmptyState title="No published grades match these filters" /></Card>
          ) : (
            <div className="space-y-3">
              {data.classes.map((c) => (
                <Card key={c.class_record_id}>
                  <details className="group">
                    <summary className="flex cursor-pointer list-none flex-wrap items-center gap-3 p-4">
                      <ChevronDown className="size-4 shrink-0 text-slate-400 transition group-open:rotate-180" />
                      <div className="min-w-0 flex-1">
                        <p className="font-medium">{c.subject} · {c.trimester}</p>
                        <p className="text-sm text-slate-500">{c.grade_level} · Section {c.section} · {c.teacher}</p>
                      </div>
                      <p className="text-sm text-slate-600">
                        Average <b>{c.average}</b> · {c.passed} passing · {c.failed} failing
                      </p>
                    </summary>
                    <ul className="divide-y divide-slate-100 border-t border-slate-100 text-sm">
                      {c.students.map((s) => (
                        <li key={s.student_id} className="flex justify-between gap-3 px-4 py-2">
                          <span>{s.name}</span>
                          <span className={s.remark === "Passed" ? "" : "text-red-600"}>{s.final_grade} · {s.remark}</span>
                        </li>
                      ))}
                    </ul>
                  </details>
                </Card>
              ))}
            </div>
          )}
        </>
      )}
    </>
  );
}
