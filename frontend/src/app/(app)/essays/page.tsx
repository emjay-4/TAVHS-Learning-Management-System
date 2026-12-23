"use client";

import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, Card, EmptyState, Input, PageHeader, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useData } from "@/lib/useData";

type Essay = {
  answer_id: number;
  quiz_title: string;
  student: string;
  section: string;
  attempt_number: number;
  question_text: string;
  max_points: number;
  answer_text: string;
  points: number | null;
  released: boolean;
};

export default function EssayCheckingPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <Checking />
    </RequireRole>
  );
}

function Checking() {
  const [checked, setChecked] = useState(false);
  const { data, error, loading, reload } = useData<{ essays: Essay[] }>(`essays${checked ? "?checked=1" : ""}`);

  return (
    <>
      <PageHeader
        title="Essay Checking"
        actions={
          <Button variant="secondary" onClick={() => setChecked(!checked)}>
            {checked ? "Show unchecked" : "Show checked"}
          </Button>
        }
      />
      {error && <Alert>{error}</Alert>}
      {!data || loading ? (
        !error && <Spinner />
      ) : data.essays.length === 0 ? (
        <Card>
          <EmptyState title={checked ? "No checked essays yet" : "No essays waiting"} />
        </Card>
      ) : (
        <div className="space-y-4">
          {data.essays.map((e) => (
            <Item key={e.answer_id} essay={e} saved={reload} />
          ))}
        </div>
      )}
    </>
  );
}

function Item({ essay, saved }: { essay: Essay; saved: () => void }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(e.currentTarget));
    setBusy(true);
    setError("");
    try {
      await api(`essays/${essay.answer_id}`, { method: "PUT", body });
      saved();
    } catch (err) {
      setError((err as ApiError).message);
      setBusy(false);
    }
  }

  return (
    <Card className="space-y-3 p-5 text-sm">
      <p className="text-xs text-slate-500">
        {essay.quiz_title} · {essay.student} ({essay.section}) · Attempt {essay.attempt_number}
      </p>
      <p className="font-medium text-slate-900">{essay.question_text}</p>
      <p className="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-slate-800">{essay.answer_text}</p>
      {error && <Alert>{error}</Alert>}
      <form onSubmit={submit} className="flex items-center justify-end gap-2">
        <label className="flex items-center gap-2">
          Points
          <Input name="points" type="number" step="0.5" min={0} max={essay.max_points} className="w-24"
            defaultValue={essay.points ?? ""} disabled={essay.released} required />
          <span className="text-slate-500">of {essay.max_points}</span>
        </label>
        {!essay.released && <Button type="submit" loading={busy}>Save</Button>}
      </form>
    </Card>
  );
}
