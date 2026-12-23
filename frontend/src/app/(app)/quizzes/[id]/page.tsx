"use client";

import { Check, Pencil, Send, Trash2, Upload } from "lucide-react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useState } from "react";
import { classLine, QuizFacts, StatusBadge } from "@/components/QuizInfo";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, buttonClass, Card, Modal, PageHeader, Spinner, Textarea } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useUser } from "@/lib/auth";
import { formatDateTime, questionTypeLabel, roleLabel } from "@/lib/format";
import type { QuizComment, QuizDetail } from "@/lib/types";
import { useData } from "@/lib/useData";

const actionLabel: Record<QuizComment["action"], string> = {
  COMMENT: "Comment",
  APPROVED: "Approved",
  REJECTED: "Rejected",
  REVISION_REQUESTED: "Requested revisions",
};

export default function QuizPage() {
  return (
    <RequireRole roles={["TEACHER", "HEAD_TEACHER", "PRINCIPAL"]}>
      <Detail />
    </RequireRole>
  );
}

function Detail() {
  const { id } = useParams<{ id: string }>();
  const user = useUser();
  const router = useRouter();
  const { data, error, reload } = useData<QuizDetail>(`quizzes/${id}`);
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState("");
  const [failed, setFailed] = useState("");
  const [confirmDelete, setConfirmDelete] = useState(false);

  if (error) return <Alert>{error}</Alert>;
  if (!data) return <Spinner />;
  const { quiz, questions, comments } = data;

  async function act(name: string, path: string, body?: object, method = "POST") {
    setBusy(name);
    setFailed("");
    try {
      await api(path, { method, body });
      if (method === "DELETE") return router.push("/quizzes");
      setMessage("");
      reload();
    } catch (err) {
      setFailed((err as ApiError).message);
      reload();
    }
    setBusy("");
  }

  const review = (action: QuizComment["action"]) =>
    act(action, `quizzes/${id}/review`, { action, message, revision: quiz.revision });

  const teacher = user.role === "TEACHER";
  const reviewing = user.role === "HEAD_TEACHER" && quiz.status === "FOR_REVIEW";

  return (
    <div className="space-y-6">
      <PageHeader
        title={quiz.title}
        subtitle={`${classLine(quiz)} · ${quiz.teacher}`}
        actions={
          teacher && (
            <>
              {!data.released && (
                <Link href={`/quizzes/${id}/edit`} className={buttonClass("secondary")}>
                  <Pencil className="size-4" /> Edit
                </Link>
              )}
              {!data.released && (
                <Button variant="ghost" onClick={() => setConfirmDelete(true)}>
                  <Trash2 className="size-4" /> Delete
                </Button>
              )}
              {(quiz.status === "DRAFT" || quiz.status === "REVISION_REQUESTED") && (
                <Button loading={busy === "submit"} onClick={() => act("submit", `quizzes/${id}/submit`)}>
                  <Send className="size-4" /> Submit for review
                </Button>
              )}
              {quiz.status === "APPROVED" && (
                <Button loading={busy === "publish"} onClick={() => act("publish", `quizzes/${id}/publish`)}>
                  <Upload className="size-4" /> Publish
                </Button>
              )}
              {data.started && (
                <Link href={`/results/${id}`} className={buttonClass("secondary")}>
                  Results
                </Link>
              )}
            </>
          )
        }
      />

      {failed && <Alert>{failed}</Alert>}

      <Card className="space-y-3 p-5">
        <div className="flex items-center gap-2">
          <StatusBadge value={quiz.status} />
          <span className="text-sm text-slate-500">{quiz.type === "EXAM" ? "Exam" : "Quiz"}</span>
        </div>
        <QuizFacts quiz={quiz} />
        {quiz.instructions && <p className="whitespace-pre-line text-sm text-slate-700">{quiz.instructions}</p>}
        <p className="text-xs text-slate-500">
          Answer key after release: {quiz.show_answer_key ? "shown to students" : "hidden"}
        </p>
      </Card>

      {(comments.length > 0 || user.role === "PRINCIPAL" || reviewing) && (
        <Card className="space-y-4 p-5">
          <h2 className="font-semibold">{reviewing ? "Your review" : "Comments"}</h2>
          {comments.map((c) => (
            <div key={c.comment_id} className="border-l-2 border-brand-200 pl-3 text-sm">
              <p className="font-medium text-slate-800">
                {actionLabel[c.action]} · {c.author} ({roleLabel[c.author_role]})
              </p>
              {c.message && <p className="whitespace-pre-line text-slate-700">{c.message}</p>}
              <p className="text-xs text-slate-400">{formatDateTime(c.created_at)}</p>
            </div>
          ))}
          {(reviewing || user.role === "PRINCIPAL") && (
            <>
              <Textarea aria-label="Comment" rows={3} maxLength={2000} value={message} onChange={(e) => setMessage(e.target.value)}
                placeholder={reviewing ? "Comment for the teacher (needed to reject or request revisions)" : "Comment for the teacher"} />
              <div className="flex flex-wrap justify-end gap-2">
                {reviewing ? (
                  <>
                    <Button variant="danger" loading={busy === "REJECTED"} onClick={() => review("REJECTED")}>Reject</Button>
                    <Button variant="secondary" loading={busy === "REVISION_REQUESTED"} onClick={() => review("REVISION_REQUESTED")}>
                      Request revisions
                    </Button>
                    <Button loading={busy === "APPROVED"} onClick={() => review("APPROVED")}>
                      <Check className="size-4" /> Approve
                    </Button>
                  </>
                ) : (
                  <Button loading={busy === "comment"} disabled={!message.trim()}
                    onClick={() => act("comment", `quizzes/${id}/comments`, { message })}>
                    Post comment
                  </Button>
                )}
              </div>
            </>
          )}
        </Card>
      )}

      <div className="space-y-3">
        <h2 className="font-semibold">Questions and answer key</h2>
        {questions.length === 0 && <Alert>No questions yet.</Alert>}
        {questions.map((q, i) => (
          <Card key={q.question_id} className="p-5 text-sm">
            <p className="text-xs text-slate-500">
              {questionTypeLabel[q.type]} · {q.points} {q.points === 1 ? "point" : "points"}
            </p>
            <p className="mt-1 whitespace-pre-line font-medium text-slate-900">{i + 1}. {q.question_text}</p>
            {q.choices.length > 0 && (
              <ul className="mt-2 space-y-1">
                {q.choices.map((c) => (
                  <li key={c.choice_id} className={c.is_correct ? "flex items-center gap-2 font-medium text-brand-800" : "flex items-center gap-2 text-slate-600"}>
                    {c.is_correct ? <Check className="size-4" /> : <span className="size-4" />}
                    {c.choice_text}
                  </li>
                ))}
              </ul>
            )}
            {q.type === "IDENTIFICATION" && (
              <p className="mt-2 whitespace-pre-line text-brand-800">Answer: {q.answer_text}</p>
            )}
          </Card>
        ))}
      </div>

      {confirmDelete && (
        <Modal title="Delete this quiz?" onClose={() => setConfirmDelete(false)}>
          <p className="text-sm text-slate-600">
            {quiz.title} will be removed.{data.started && " Students have already taken it, and their attempts will no longer be shown."}
          </p>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setConfirmDelete(false)}>Cancel</Button>
            <Button variant="danger" loading={busy === "delete"} onClick={() => act("delete", `quizzes/${id}`, undefined, "DELETE")}>
              Delete
            </Button>
          </div>
        </Modal>
      )}
    </div>
  );
}
