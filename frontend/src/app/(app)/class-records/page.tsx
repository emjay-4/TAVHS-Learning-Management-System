"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, Card, EmptyState, PageHeader, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import type { TeacherClass } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function Page() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <ClassRecords />
    </RequireRole>
  );
}

function ClassRecords() {
  const router = useRouter();
  const { data, error } = useData<{ classes: TeacherClass[] }>("class-records");
  const [failed, setFailed] = useState("");

  async function open(teacher_subject_id: number, trimester_id: number) {
    setFailed("");
    try {
      const record = await api<{ class_record_id: number }>("class-records", {
        method: "POST",
        body: { teacher_subject_id, trimester_id },
      });
      router.push(`/class-records/${record.class_record_id}`);
    } catch (e) {
      setFailed((e as ApiError).message);
    }
  }

  return (
    <>
      <PageHeader title="Class Records" subtitle="One record per subject, section and trimester" />
      {(error || failed) && <div className="mb-4"><Alert>{error || failed}</Alert></div>}
      {!data ? (
        !error && <Spinner />
      ) : data.classes.length === 0 ? (
        <Card>
          <EmptyState title="No classes yet">
            Pick your subjects and sections in{" "}
            <Link href="/my-subjects" className="font-medium text-brand-700 underline">
              My Subjects
            </Link>
            .
          </EmptyState>
        </Card>
      ) : (
        <Card>
          <ul className="divide-y divide-slate-100">
            {data.classes.map((c) => (
              <li key={c.teacher_subject_id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                  <p className="font-medium">{c.subject}</p>
                  <p className="text-sm text-slate-500">{c.grade_level} · Section {c.section}</p>
                </div>
                <div className="flex flex-wrap gap-2">
                  {c.trimesters.map((t) => (
                    <Button key={t.trimester_id} variant="secondary" onClick={() => open(c.teacher_subject_id, t.trimester_id)}>
                      {t.name}
                    </Button>
                  ))}
                </div>
              </li>
            ))}
          </ul>
        </Card>
      )}
    </>
  );
}
