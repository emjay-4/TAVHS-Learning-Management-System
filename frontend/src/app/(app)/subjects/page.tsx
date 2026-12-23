"use client";

import { Pencil, Plus } from "lucide-react";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Button, Card, Field, Input, Modal, PageHeader, Spinner, Textarea } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import type { Registration } from "@/lib/types";
import { useData } from "@/lib/useData";

type Subject = {
  subject_id: number;
  subject_name: string;
  description: string | null;
  status: string;
  grade_levels: string[];
  head: string | null;
  is_mine: boolean;
};

export default function SubjectsPage() {
  return (
    <RequireRole roles={["HEAD_TEACHER"]}>
      <Subjects />
    </RequireRole>
  );
}

function Subjects() {
  const { data, error, reload } = useData<{ subjects: Subject[] }>("subjects");
  const [editing, setEditing] = useState<Subject | "new" | null>(null);

  return (
    <>
      <PageHeader
        title="Subjects"
        subtitle="Add a subject when DepEd adds one. You can edit only your own subject."
        actions={
          <Button onClick={() => setEditing("new")}>
            <Plus className="size-4" /> Add subject
          </Button>
        }
      />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <Card className="overflow-x-auto">
          <table className="w-full min-w-[40rem] text-left text-sm">
            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th className="px-4 py-3 font-medium">Subject</th>
                <th className="px-4 py-3 font-medium">Grade levels</th>
                <th className="px-4 py-3 font-medium">Head Teacher</th>
                <th className="px-4 py-3" />
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {data.subjects.map((s) => (
                <tr key={s.subject_id} className={s.is_mine ? "bg-brand-50/60" : undefined}>
                  <td className="px-4 py-3">
                    <p className="font-medium text-slate-900">
                      {s.subject_name} {s.is_mine && <Badge tone="green">Yours</Badge>}
                    </p>
                    <p className="text-slate-500">{s.description}</p>
                  </td>
                  <td className="px-4 py-3 text-slate-600">{s.grade_levels.map((g) => g.replace("Grade ", "")).join(", ")}</td>
                  <td className="px-4 py-3 text-slate-600">{s.head ?? <span className="text-slate-400">None yet</span>}</td>
                  <td className="px-4 py-3 text-right">
                    {s.is_mine && (
                      <Button variant="secondary" className="h-8" onClick={() => setEditing(s)}>
                        <Pencil className="size-3.5" /> Edit
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}

      {editing && (
        <SubjectModal
          subject={editing === "new" ? undefined : editing}
          onClose={() => setEditing(null)}
          onSaved={() => {
            setEditing(null);
            reload();
          }}
        />
      )}
    </>
  );
}

function SubjectModal({ subject, onClose, onSaved }: { subject?: Subject; onClose: () => void; onSaved: () => void }) {
  const lookups = useData<Registration>("registration-options");
  const [grades, setGrades] = useState<number[]>([]);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const errors = error?.errors ?? {};

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const body = {
        ...Object.fromEntries(new FormData(e.currentTarget)),
        ...(!subject && { grade_level_ids: grades }),
      };
      await api(subject ? `subjects/${subject.subject_id}` : "subjects", { method: subject ? "PUT" : "POST", body });
      onSaved();
    } catch (err) {
      setError(err as ApiError);
      setBusy(false);
    }
  }

  return (
    <Modal title={subject ? "Edit subject" : "Add subject"} onClose={onClose}>
      <form onSubmit={submit} className="space-y-4">
        {error && <Alert>{error.message}</Alert>}
        <Field label="Subject name" error={errors.subject_name}>
          <Input name="subject_name" maxLength={100} defaultValue={subject?.subject_name} required />
        </Field>
        <Field label="Description (optional)" error={errors.description}>
          <Textarea name="description" rows={3} maxLength={2000} defaultValue={subject?.description ?? ""} />
        </Field>
        {!subject && (
          <fieldset>
            <legend className="mb-1.5 text-sm font-medium text-slate-700">Grade levels that take it</legend>
            <div className="flex flex-wrap gap-3">
              {lookups.data?.grade_levels.map((g) => (
                <label key={g.grade_level_id} className="flex items-center gap-2 text-sm">
                  <input
                    type="checkbox"
                    className="size-4 accent-brand-700"
                    checked={grades.includes(g.grade_level_id)}
                    onChange={(e) =>
                      setGrades(e.target.checked ? [...grades, g.grade_level_id] : grades.filter((id) => id !== g.grade_level_id))
                    }
                  />
                  {g.name}
                </label>
              ))}
            </div>
            {errors.grade_level_ids && <p className="mt-1 text-xs font-medium text-red-600">{errors.grade_level_ids[0]}</p>}
          </fieldset>
        )}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" loading={busy} disabled={!subject && !grades.length}>
            Save
          </Button>
        </div>
      </form>
    </Modal>
  );
}
