"use client";

import { MessageSquare } from "lucide-react";
import { useState } from "react";
import { CommentCard } from "@/components/CommentCard";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Card, cx, EmptyState, PageHeader, Spinner } from "@/components/ui";
import type { Comment } from "@/lib/types";
import { useData } from "@/lib/useData";

const tabs = [
  { value: "OPEN", label: "Open" },
  { value: "RESOLVED", label: "Resolved" },
  { value: "", label: "All" },
];

export default function CommentsPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <Comments />
    </RequireRole>
  );
}

function Comments() {
  const [status, setStatus] = useState("OPEN");
  const { data, error, loading, reload } = useData<{ comments: Comment[] }>(
    status ? `comments?status=${status}` : "comments",
  );

  return (
    <>
      <PageHeader title="Comments" subtitle="Feedback from the Head Teacher and Principal. Fix the lesson, then mark it resolved." />
      <div className="mb-4 inline-flex rounded-lg border border-slate-200 bg-white p-1">
        {tabs.map((t) => (
          <button
            key={t.label}
            type="button"
            aria-pressed={status === t.value}
            onClick={() => setStatus(t.value)}
            className={cx("rounded-md px-4 py-1.5 text-sm font-medium", status === t.value ? "bg-brand-700 text-white" : "text-slate-600")}
          >
            {t.label}
          </button>
        ))}
      </div>
      {error && <Alert>{error}</Alert>}
      {!data || loading ? (
        !error && <Spinner />
      ) : (
        <Card>
          {data.comments.length === 0 ? (
            <EmptyState title="No comments here" icon={MessageSquare} />
          ) : (
            <div className="divide-y divide-slate-100">
              {data.comments.map((c) => (
                <CommentCard key={c.comment_id} comment={c} showLesson canResolve onResolved={reload} />
              ))}
            </div>
          )}
        </Card>
      )}
    </>
  );
}
