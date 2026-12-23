"use client";

import { ArrowLeft } from "lucide-react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { LessonBrowser } from "@/components/LessonBrowser";
import { RequireRole } from "@/components/RequireRole";
import { PageHeader } from "@/components/ui";
import { useUser } from "@/lib/auth";
import type { Lookups } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function SubjectPage() {
  const user = useUser();
  const id = Number(useParams<{ id: string }>().id) || 0;
  const lookups = useData<Lookups>("lookups");
  const subject = lookups.data?.subject_grade_levels.find((s) => s.subject_id === id)?.subject;

  return (
    <RequireRole roles={["STUDENT"]}>
      <Link href="/dashboard" className="mb-3 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-brand-700">
        <ArrowLeft className="size-4" /> My subjects
      </Link>
      <PageHeader title={subject ?? "Subject"} subtitle={user.grade_level} />
      <LessonBrowser subjectId={id} />
    </RequireRole>
  );
}
