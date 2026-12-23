"use client";

import { Check } from "lucide-react";
import { useParams } from "next/navigation";
import { useState } from "react";
import { classLine } from "@/components/QuizInfo";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Button, Card, Modal, PageHeader, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useUser } from "@/lib/auth";
import type { Question, Quiz } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function ResultPage() {
  const role = useUser().role;
  return (
    <RequireRole roles={["TEACHER", "STUDENT"]}>
      {role === "STUDENT" ? <Mine /> : <Class />}
    </RequireRole>
  );
}

type MineData = {
  quiz: Quiz;
  score: number;
  max_score: number;
  review: (Question & { your_choice_id: number | null; your_answer: string | null; your_points: number | null })[] | null;
};

function Mine() {
  const { id } = useParams<{ id: string }>();
  const { data, error } = useData<MineData>(`results/${id}`);

  if (error) return <Alert>These results are not available yet.</Alert>;
  if (!data) return <Spinner />;

  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <PageHeader title={data.quiz.title} subtitle={classLine(data.quiz)} />
      <Card className="p-6 text-center">
        <p className="text-4xl font-semibold text-brand-800">{data.score} / {data.max_score}</p>
        <p className="text-sm text-slate-500">Your highest score</p>
      </Card>
      {data.review?.map((q, i) => (
        <Card key={q.question_id} className="space-y-2 p-5 text-sm">
          <p className="whitespace-pre-line font-medium text-slate-900">{i + 1}. {q.question_text}</p>
          <p className="text-xs text-slate-500">{q.your_points ?? 0} of {q.points} points</p>
          {q.choices.length > 0 ? (
            <ul className="space-y-1">
              {q.choices.map((c) => (
                <li key={c.choice_id} className={c.is_correct ? "flex items-center gap-2 font-medium text-brand-800" : "flex items-center gap-2 text-slate-600"}>
                  {c.is_correct ? <Check className="size-4" /> : <span className="size-4" />}
                  {c.choice_text}
                  {q.your_choice_id === c.choice_id && <Badge>Your answer</Badge>}
                </li>
              ))}
            </ul>
          ) : (
            <>
              <p className="whitespace-pre-line text-slate-700">Your answer: {q.your_answer || "(none)"}</p>
              {q.type === "IDENTIFICATION" && <p className="whitespace-pre-line text-brand-800">Correct: {q.answer_text}</p>}
            </>
          )}
        </Card>
      ))}
    </div>
  );
}

type ClassData = {
  quiz: Quiz & { show_answer_key: boolean };
  released: boolean;
  blocker: string | null;
  students: {
    student_id: number;
    name: string;
    section: string;
    attempts: number;
    score: number | null;
    state: "NOT_TAKEN" | "ANSWERING" | "TO_CHECK" | "DONE";
  }[];
};

const state = { NOT_TAKEN: "Not taken", ANSWERING: "Answering now", TO_CHECK: "Essay to check", DONE: "Checked" };

function Class() {
  const { id } = useParams<{ id: string }>();
  const { data, error, reload } = useData<ClassData>(`results/${id}`);
  const [confirm, setConfirm] = useState(false);
  const [showKey, setShowKey] = useState(false);
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState("");

  if (error) return <Alert>{error}</Alert>;
  if (!data) return <Spinner />;

  async function release() {
    setBusy(true);
    setFailed("");
    try {
      await api(`results/${id}/release`, { method: "POST", body: { show_answer_key: showKey } });
    } catch (err) {
      setFailed((err as ApiError).message);
    }
    setBusy(false);
    setConfirm(false);
    reload();
  }

  return (
    <div className="space-y-4">
      <PageHeader
        title={data.quiz.title}
        subtitle={classLine(data.quiz)}
        actions={
          data.released ? <Badge tone="green">Results released</Badge> : (
            <Button disabled={!!data.blocker} onClick={() => { setShowKey(data.quiz.show_answer_key); setConfirm(true); }}>
              Release results
            </Button>
          )
        }
      />
      {failed && <Alert>{failed}</Alert>}
      {!data.released && data.blocker && <Alert>{data.blocker}</Alert>}
      <Card className="overflow-x-auto">
        <table className="w-full text-left text-sm">
          <thead className="border-b border-slate-200 text-slate-500">
            <tr>
              {["Student", "Section", "Attempts", "Status", `Highest score (of ${data.quiz.total_points})`].map((h) => (
                <th key={h} className="px-4 py-3 font-medium">{h}</th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {data.students.map((s) => (
              <tr key={s.student_id}>
                <td className="px-4 py-3 font-medium text-slate-900">{s.name}</td>
                <td className="px-4 py-3">{s.section}</td>
                <td className="px-4 py-3">{s.attempts}</td>
                <td className="px-4 py-3">{state[s.state]}</td>
                <td className="px-4 py-3">{s.score ?? "-"}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </Card>

      {confirm && (
        <Modal title="Release results?" onClose={() => setConfirm(false)}>
          <p className="text-sm text-slate-600">
            Students will see their scores, and the scores are saved for the grading system. After this the quiz and its
            points cannot be changed.
          </p>
          <label className="mt-3 flex items-center gap-2 text-sm">
            <input type="checkbox" className="accent-brand-700" checked={showKey} onChange={(e) => setShowKey(e.target.checked)} />
            Also show the answer key
          </label>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setConfirm(false)}>Cancel</Button>
            <Button loading={busy} onClick={release}>Release</Button>
          </div>
        </Modal>
      )}
    </div>
  );
}
