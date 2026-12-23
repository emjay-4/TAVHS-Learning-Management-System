"use client";

import Link from "next/link";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, buttonClass, Card, EmptyState, PageHeader, Spinner } from "@/components/ui";
import { formatDate } from "@/lib/format";
import type { TeacherClass } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function Page() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <Publish />
    </RequireRole>
  );
}

function Publish() {
  const { data, error } = useData<{ classes: TeacherClass[] }>("class-records");
  const records = data?.classes.flatMap((c) =>
    c.trimesters.filter((t) => t.class_record_id).map((t) => ({ ...c, ...t })),
  );

  return (
    <>
      <PageHeader title="Publish Grades" subtitle="Only you see grades until you publish them" />
      {error && <Alert>{error}</Alert>}
      {!records ? (
        !error && <Spinner />
      ) : (
        <Card>
          {records.length === 0 ? (
            <EmptyState title="No class record opened yet">Open one under Class Records first.</EmptyState>
          ) : (
            <ul className="divide-y divide-slate-100">
              {records.map((r) => (
                <li key={r.class_record_id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                  <div>
                    <p className="font-medium">{r.subject} · {r.name}</p>
                    <p className="text-sm text-slate-500">{r.grade_level} · Section {r.section}</p>
                  </div>
                  <div className="flex items-center gap-3">
                    {r.published_at ? (
                      <Badge tone="green">Published {formatDate(r.published_at)}</Badge>
                    ) : (
                      <Badge tone="amber">Not published</Badge>
                    )}
                    <Link href={`/class-records/${r.class_record_id}`} className={buttonClass("secondary")}>
                      {r.published_at ? "Open" : "Review and publish"}
                    </Link>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </Card>
      )}
    </>
  );
}
