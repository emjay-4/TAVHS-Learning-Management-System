"use client";

import { ArrowLeft, Download, ExternalLink, Pencil, Trash2 } from "lucide-react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useState } from "react";
import { CommentCard } from "@/components/CommentCard";
import { Alert, Badge, Button, buttonClass, Card, EmptyState, Modal, PageHeader, Spinner, Textarea } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useUser } from "@/lib/auth";
import { formatDate, formatSize } from "@/lib/format";
import type { Comment, Lesson } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function LessonPage() {
  const user = useUser();
  const router = useRouter();
  const id = Number(useParams<{ id: string }>().id) || 0;
  const { data, error, reload } = useData<{ lesson: Lesson; comments?: Comment[] }>(`lessons/${id}`);
  const [confirming, setConfirming] = useState(false);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState("");
  const [actionError, setActionError] = useState("");

  if (error) return <Alert>{error}</Alert>;
  if (!data || data.lesson.lesson_id !== id) return <Spinner />;

  const { lesson, comments = [] } = data;
  const isTeacher = user.role === "TEACHER";
  const canComment = (user.role === "HEAD_TEACHER" || user.role === "PRINCIPAL") && !lesson.deleted_at;
  // The version stops the viewer from showing a replaced PDF from cache.
  const fileUrl = `/api/lessons/${lesson.lesson_id}/file?v=${encodeURIComponent(lesson.updated_at)}`;

  async function run(action: () => Promise<unknown>) {
    setBusy(true);
    setActionError("");
    try {
      await action();
    } catch (e) {
      setActionError((e as ApiError).message);
    } finally {
      setBusy(false);
    }
  }

  const remove = () =>
    run(async () => {
      try {
        await api(`lessons/${lesson.lesson_id}`, { method: "DELETE" });
        router.push("/lessons");
      } finally {
        setConfirming(false);
      }
    });

  const post = (e: React.FormEvent) => {
    e.preventDefault();
    run(async () => {
      await api(`lessons/${lesson.lesson_id}/comments`, { method: "POST", body: { message } });
      setMessage("");
      reload();
    });
  };

  return (
    <>
      <button type="button" onClick={() => router.back()} className="mb-3 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-brand-700">
        <ArrowLeft className="size-4" /> Back
      </button>

      <PageHeader
        title={lesson.title}
        subtitle={`${lesson.subject} · ${lesson.grade_level} · ${lesson.trimester} · SY ${lesson.school_year}${lesson.module_number ? ` · Module ${lesson.module_number}` : ""}`}
        actions={
          <>
            <a href={`${fileUrl}&download=1`} className={buttonClass()}>
              <Download className="size-4" /> Download PDF
            </a>
            <a href={fileUrl} target="_blank" rel="noopener" className={buttonClass("secondary")}>
              <ExternalLink className="size-4" /> Open
            </a>
            {isTeacher && !lesson.deleted_at && (
              <>
                <Link href={`/lessons/${lesson.lesson_id}/edit`} className={buttonClass("secondary")}>
                  <Pencil className="size-4" /> Edit
                </Link>
                <Button variant="ghost" onClick={() => setConfirming(true)} className="text-red-600">
                  <Trash2 className="size-4" /> Delete
                </Button>
              </>
            )}
          </>
        }
      />

      {lesson.deleted_at && (
        <div className="mb-4">
          <Alert>Deleted on {formatDate(lesson.deleted_at)}. Students can no longer see this lesson.</Alert>
        </div>
      )}
      {actionError && (
        <div className="mb-4">
          <Alert>{actionError}</Alert>
        </div>
      )}

      <div className={user.role === "STUDENT" ? "space-y-4" : "grid items-start gap-6 lg:grid-cols-[1fr_22rem]"}>
        <div className="space-y-4">
          <Card className="p-5">
            <p className="whitespace-pre-wrap text-sm text-slate-700">{lesson.description || "No description."}</p>
            <p className="mt-3 text-xs text-slate-500">
              Posted by {lesson.teacher} on {formatDate(lesson.created_at)} · {lesson.file_name} ({formatSize(lesson.file_size)})
            </p>
          </Card>
          <Card className="overflow-hidden">
            <iframe key={fileUrl} src={fileUrl} title={`PDF of ${lesson.title}`} className="h-[75vh] w-full" />
          </Card>
        </div>

        {user.role !== "STUDENT" && (
          <Card>
            <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
              <h2 className="font-semibold">Comments</h2>
              <Badge tone={lesson.open_comments ? "amber" : "gray"}>{comments.filter((c) => c.status === "OPEN").length} open</Badge>
            </div>
            {canComment && (
              <form onSubmit={post} className="space-y-2 border-b border-slate-100 p-4">
                <Textarea
                  aria-label="New comment"
                  rows={3}
                  maxLength={2000}
                  required
                  value={message}
                  onChange={(e) => setMessage(e.target.value)}
                  placeholder="Describe the problem or suggestion…"
                />
                <Button type="submit" loading={busy} disabled={!message.trim()} className="w-full">
                  Send to teacher
                </Button>
              </form>
            )}
            {comments.length === 0 ? (
              <EmptyState title="No comments" />
            ) : (
              <div className="divide-y divide-slate-100">
                {comments.map((c) => (
                  <CommentCard key={c.comment_id} comment={c} canResolve={isTeacher} onResolved={reload} />
                ))}
              </div>
            )}
          </Card>
        )}
      </div>

      {confirming && (
        <Modal title="Delete this lesson?" onClose={() => setConfirming(false)}>
          <p className="text-sm text-slate-600">
            “{lesson.title}” will disappear for students. Its comments are kept.
          </p>
          <div className="mt-5 flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setConfirming(false)}>
              Cancel
            </Button>
            <Button variant="danger" loading={busy} onClick={remove}>
              Delete lesson
            </Button>
          </div>
        </Modal>
      )}
    </>
  );
}
