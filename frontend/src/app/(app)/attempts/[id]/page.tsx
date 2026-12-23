"use client";

import { Clock } from "lucide-react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useCallback, useEffect, useRef, useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, buttonClass, Card, cx, Input, Modal, PageHeader, Spinner, Textarea } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import type { Question } from "@/lib/types";
import { useData } from "@/lib/useData";

type Answer = { question_id: number; choice_id?: number | null; answer_text?: string | null };

type Data =
  | { submitted: true; auto_submitted: boolean; title: string }
  | {
      submitted: false;
      title: string;
      instructions: string | null;
      attempt_number: number;
      seconds_left: number;
      questions: Question[];
      answers: Answer[];
    };

export default function AttemptPage() {
  return (
    <RequireRole roles={["STUDENT"]}>
      <Load />
    </RequireRole>
  );
}

function Load() {
  const { id } = useParams<{ id: string }>();
  const { data, error } = useData<Data>(`attempts/${id}`);

  if (error) return <Alert>{error}</Alert>;
  if (!data) return <Spinner />;
  if (data.submitted) return <Done title={data.title} />;
  return <Take id={id} data={data} />;
}

function Done({ title }: { title: string }) {
  return (
    <Card className="mx-auto max-w-lg space-y-3 p-6 text-center">
      <h1 className="text-xl font-semibold">{title}</h1>
      <p className="text-slate-600">Your answers were submitted. Your score appears after your teacher releases results.</p>
      <Link href="/my-quizzes" className={buttonClass()}>Back to My Quizzes</Link>
    </Card>
  );
}

function Take({ id, data }: { id: string; data: Extract<Data, { submitted: false }> }) {
  const [answers, setAnswers] = useState<Record<number, Answer>>(() =>
    Object.fromEntries(data.answers.map((a) => [a.question_id, a])),
  );
  const [deadline] = useState(() => Date.now() + data.seconds_left * 1000);
  const [left, setLeft] = useState(data.seconds_left);
  const [done, setDone] = useState(false);
  const [busy, setBusy] = useState(false);
  const [confirm, setConfirm] = useState(false);
  const [error, setError] = useState("");
  const latest = useRef(answers);
  const dirty = useRef(false);

  const submit = useCallback(async () => {
    setBusy(true);
    try {
      await api(`attempts/${id}/submit`, { method: "POST", body: { answers: Object.values(latest.current) } });
      setDone(true);
    } catch (err) {
      setError((err as ApiError).message);
      setBusy(false);
    }
  }, [id]);

  // Saved as the student goes, so a closed tab or a timeout keeps what was answered.
  useEffect(() => {
    latest.current = answers;
    if (!dirty.current || done) return;
    const timer = setTimeout(() => {
      api(`attempts/${id}/answers`, { method: "PUT", body: { answers: Object.values(answers) } })
        .then(() => setError(""))
        .catch((e: ApiError) => setError(`Not saved: ${e.message}`));
    }, 800);
    return () => clearTimeout(timer);
  }, [answers, done, id]);

  useEffect(() => {
    if (done) return;
    const tick = setInterval(() => setLeft(Math.max(0, Math.round((deadline - Date.now()) / 1000))), 500);
    return () => clearInterval(tick);
  }, [deadline, done]);

  const timeUp = left === 0;
  useEffect(() => {
    if (!timeUp || done) return;
    const timer = setTimeout(submit, 0);
    return () => clearTimeout(timer);
  }, [timeUp, done, submit]);

  if (done) return <Done title={data.title} />;

  const set = (question_id: number, patch: Partial<Answer>) => {
    dirty.current = true;
    setAnswers((all) => ({ ...all, [question_id]: { ...all[question_id], question_id, ...patch } }));
  };
  const answered = data.questions.filter((q) => {
    const a = answers[q.question_id!];
    return a?.choice_id || a?.answer_text?.trim();
  }).length;

  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <PageHeader title={data.title} subtitle={[`Attempt ${data.attempt_number}`, data.instructions].filter(Boolean).join(" · ")} />
      <div className="sticky top-14 z-20 flex items-center justify-between rounded-lg border border-slate-200 bg-white px-4 py-2 shadow-sm lg:top-2">
        <span className="text-sm text-slate-600">{answered} of {data.questions.length} answered</span>
        <span role="timer" className={cx("flex items-center gap-2 font-semibold tabular-nums", left <= 60 && "text-red-600")}>
          <Clock className="size-4" />
          {Math.floor(left / 60)}:{String(left % 60).padStart(2, "0")}
        </span>
      </div>
      {error && <Alert>{error}</Alert>}

      {data.questions.map((q, i) => (
        <Card key={q.question_id} className="space-y-3 p-5">
          <p className="whitespace-pre-line font-medium text-slate-900">{i + 1}. {q.question_text}</p>
          <p className="text-xs text-slate-500">{q.points} {q.points === 1 ? "point" : "points"}</p>
          {q.choices.length > 0 ? (
            <div className="space-y-2">
              {q.choices.map((c) => (
                <label key={c.choice_id} className="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                  <input type="radio" name={`q${q.question_id}`} className="accent-brand-700"
                    checked={answers[q.question_id!]?.choice_id === c.choice_id}
                    onChange={() => set(q.question_id!, { choice_id: c.choice_id })} />
                  {c.choice_text}
                </label>
              ))}
            </div>
          ) : q.type === "ESSAY" ? (
            <Textarea aria-label={`Answer ${i + 1}`} rows={6} maxLength={10000} value={answers[q.question_id!]?.answer_text ?? ""}
              onChange={(e) => set(q.question_id!, { answer_text: e.target.value })} />
          ) : (
            <Input aria-label={`Answer ${i + 1}`} maxLength={500} value={answers[q.question_id!]?.answer_text ?? ""}
              onChange={(e) => set(q.question_id!, { answer_text: e.target.value })} />
          )}
        </Card>
      ))}

      <div className="flex justify-end">
        <Button loading={busy} onClick={() => setConfirm(true)}>Submit</Button>
      </div>

      {confirm && (
        <Modal title="Submit your answers?" onClose={() => setConfirm(false)}>
          <p className="text-sm text-slate-600">
            You answered {answered} of {data.questions.length}. You cannot change this attempt after submitting.
          </p>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setConfirm(false)}>Keep answering</Button>
            <Button loading={busy} onClick={() => { setConfirm(false); submit(); }}>Submit</Button>
          </div>
        </Modal>
      )}
    </div>
  );
}
