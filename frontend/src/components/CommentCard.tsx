"use client";

import { Check } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { api, ApiError } from "@/lib/api";
import { formatDate, roleLabel } from "@/lib/format";
import type { Comment } from "@/lib/types";
import { Alert, Badge, Button } from "./ui";

export function CommentCard({
  comment,
  canResolve,
  showLesson,
  onResolved,
}: {
  comment: Comment;
  canResolve?: boolean;
  showLesson?: boolean;
  onResolved?: () => void;
}) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function resolve() {
    setBusy(true);
    setError("");
    try {
      await api(`comments/${comment.comment_id}/resolve`, { method: "PATCH" });
      onResolved?.();
    } catch (e) {
      setError((e as ApiError).message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <article className="space-y-2 p-4">
      {showLesson && (
        <div className="flex flex-wrap items-center gap-2">
          <Link href={`/lessons/${comment.lesson_id}`} className="font-medium text-slate-900 hover:text-brand-700">
            {comment.lesson_title}
          </Link>
          {comment.subject && <span className="text-xs text-slate-500">{comment.subject} · {comment.grade_level}</span>}
          {comment.lesson_deleted && <Badge tone="red">Lesson deleted</Badge>}
        </div>
      )}
      <div className="flex flex-wrap items-center justify-between gap-2">
        <p className="text-sm">
          <span className="font-medium text-slate-800">{comment.author}</span>
          <span className="text-slate-500"> · {roleLabel[comment.author_role]} · {formatDate(comment.created_at)}</span>
        </p>
        <Badge tone={comment.status === "OPEN" ? "amber" : "green"}>{comment.status === "OPEN" ? "Open" : "Resolved"}</Badge>
      </div>
      <p className="whitespace-pre-wrap text-sm text-slate-700">{comment.message}</p>
      {error && <Alert>{error}</Alert>}
      {canResolve && comment.status === "OPEN" && (
        <Button variant="secondary" loading={busy} onClick={resolve} className="h-8">
          <Check className="size-4" /> Mark resolved
        </Button>
      )}
    </article>
  );
}
