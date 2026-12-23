"use client";

import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, Card, EmptyState, Field, Input, PageHeader, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { componentLabel, components } from "@/lib/format";
import type { Weights } from "@/lib/types";
import { useData } from "@/lib/useData";

type Subject = {
  subject_grade_level_id: number;
  subject: string;
  grade_level: string;
} & { [K in keyof Weights]: number | null };

const fields = components.map((c) => ({ name: c.toLowerCase() as keyof Weights, label: componentLabel[c] }));

export default function Page() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <GradeComponents />
    </RequireRole>
  );
}

function GradeComponents() {
  const { data, error, reload } = useData<{ subjects: Subject[] }>("weights");

  return (
    <div className="mx-auto max-w-3xl">
      <PageHeader
        title="Grade Components"
        subtitle="Type the weights from the current DepEd table. They apply to all your sections and trimesters of that subject."
      />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : data.subjects.length === 0 ? (
        <Card><EmptyState title="No classes yet" /></Card>
      ) : (
        <div className="space-y-4">
          {data.subjects.map((s) => (
            <SubjectWeights key={s.subject_grade_level_id} subject={s} onSaved={reload} />
          ))}
        </div>
      )}
    </div>
  );
}

function SubjectWeights({ subject, onSaved }: { subject: Subject; onSaved: () => void }) {
  const [values, setValues] = useState(() => fields.map((f) => subject[f.name]?.toString() ?? ""));
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ tone: "red" | "green"; text: string } | null>(null);
  const total = values.reduce((sum, v) => sum + (Number(v) || 0), 0);

  async function save(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    setMessage(null);
    try {
      await api("weights", {
        method: "PUT",
        body: {
          subject_grade_level_id: subject.subject_grade_level_id,
          ...Object.fromEntries(fields.map((f, i) => [f.name, Number(values[i])])),
        },
      });
      setMessage({ tone: "green", text: "Weights saved." });
      onSaved();
    } catch (err) {
      setMessage({ tone: "red", text: (err as ApiError).message });
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card className="p-5">
      <h2 className="mb-4 font-semibold">{subject.subject} · {subject.grade_level}</h2>
      <form onSubmit={save} className="space-y-4">
        {message && <Alert tone={message.tone}>{message.text}</Alert>}
        <div className="grid gap-4 sm:grid-cols-3">
          {fields.map((f, i) => (
            <Field key={f.name} label={`${f.label} (%)`}>
              <Input
                type="number"
                min={0}
                max={100}
                required
                value={values[i]}
                onChange={(e) => setValues(values.map((v, j) => (j === i ? e.target.value : v)))}
              />
            </Field>
          ))}
        </div>
        <div className="flex items-center justify-between">
          <p className={total === 100 ? "text-sm text-slate-500" : "text-sm font-medium text-red-600"}>Total: {total}%</p>
          <Button type="submit" loading={busy} disabled={total !== 100}>Save</Button>
        </div>
      </form>
    </Card>
  );
}
