"use client";

import { BookOpen, Search } from "lucide-react";
import { useEffect, useState } from "react";
import { query } from "@/lib/api";
import { useUser } from "@/lib/auth";
import type { Lesson, Lookups } from "@/lib/types";
import { useData } from "@/lib/useData";
import { LessonRow } from "./LessonRow";
import { Alert, Card, EmptyState, Input, Select, Spinner } from "./ui";

/** Lessons grouped by trimester, with search and the filters each role needs. */
export function LessonBrowser({ subjectId }: { subjectId?: number }) {
  const user = useUser();
  const [text, setText] = useState("");
  const [q, setQ] = useState("");
  const [filters, setFilters] = useState({ subject_id: "", grade_level_id: "", trimester_id: "", teacher_id: "", school_year_id: "" });

  useEffect(() => {
    const timer = setTimeout(() => setQ(text.trim()), 300);
    return () => clearTimeout(timer);
  }, [text]);

  const lookups = useData<Lookups>("lookups");
  const params = { ...filters, q, subject_id: subjectId ?? filters.subject_id };
  const lessons = useData<{ lessons: Lesson[] }>(`lessons${query(params)}`);
  // Unfiltered list, only to fill the teacher dropdown of the monitoring roles.
  const monitoring = user.role === "HEAD_TEACHER" || user.role === "PRINCIPAL";
  const everything = useData<{ lessons: Lesson[] }>(monitoring ? "lessons" : null);
  const teachers = [...new Map(everything.data?.lessons.map((l) => [l.teacher_id, l.teacher]))];

  const subjects = [...new Map(lookups.data?.subject_grade_levels.map((s) => [s.subject_id, s.subject]))];

  const filter = (key: keyof typeof filters, label: string, options: [number, string][]) => (
    <Select
      aria-label={label}
      value={filters[key]}
      onChange={(e) => setFilters({ ...filters, [key]: e.target.value })}
      className="sm:w-44"
    >
      <option value="">{label}</option>
      {options.map(([id, name]) => (
        <option key={id} value={id}>
          {name}
        </option>
      ))}
    </Select>
  );

  const list = lessons.data?.lessons ?? [];
  const groups = [...new Set(list.map((l) => l.trimester_order))].sort();
  const filtered = q || Object.values(filters).some(Boolean);

  return (
    <div className="space-y-4">
      <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
        {user.role !== "STUDENT" && user.role !== "HEAD_TEACHER" && filter("subject_id", "All subjects", subjects)}
        {user.role !== "STUDENT" &&
          filter("grade_level_id", "All grade levels", lookups.data?.grade_levels.map((g) => [g.grade_level_id, g.name]) ?? [])}
        {user.role === "STUDENT" && !subjectId && filter("subject_id", "All subjects", subjects)}
        {user.role !== "STUDENT" &&
          filter("school_year_id", "All school years", lookups.data?.school_years.map((y) => [y.school_year_id, `SY ${y.name}`]) ?? [])}
        {filter("trimester_id", "All trimesters", lookups.data?.trimesters.map((t) => [t.trimester_id, t.name]) ?? [])}
        {monitoring && filter("teacher_id", "All teachers", teachers)}
        <div className="relative sm:ml-auto sm:w-64">
          <Search className="pointer-events-none absolute left-3 top-3 size-4 text-slate-400" />
          <Input
            type="search"
            aria-label="Search lessons"
            placeholder="Search lessons…"
            value={text}
            maxLength={100}
            onChange={(e) => setText(e.target.value)}
            className="pl-9"
          />
        </div>
      </div>

      {lessons.error && <Alert>{lessons.error}</Alert>}

      {!lessons.data ? (
        !lessons.error && <Spinner />
      ) : list.length === 0 ? (
        <Card>
          <EmptyState title={filtered ? "No lesson matches your search" : "No lessons yet"} icon={BookOpen}>
            {filtered ? "Try another word or clear the filters." : "Posted lessons will appear here."}
          </EmptyState>
        </Card>
      ) : (
        <div className={lessons.loading ? "space-y-6 opacity-60" : "space-y-6"}>
          {groups.map((order) => {
            const rows = list.filter((l) => l.trimester_order === order);
            return (
              <section key={order}>
                <h2 className="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                  {rows[0].trimester} <span className="font-normal">({rows.length})</span>
                </h2>
                <Card className="overflow-hidden">
                  <ul className="divide-y divide-slate-100">
                    {rows.map((l) => (
                      <LessonRow key={l.lesson_id} lesson={l} showClass={!subjectId || user.role !== "STUDENT"} />
                    ))}
                  </ul>
                </Card>
              </section>
            );
          })}
        </div>
      )}
    </div>
  );
}
