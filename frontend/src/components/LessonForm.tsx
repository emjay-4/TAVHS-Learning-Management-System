"use client";

import { FileUp } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { api, ApiError } from "@/lib/api";
import { formatSize } from "@/lib/format";
import type { Lesson, Lookups } from "@/lib/types";
import { useData } from "@/lib/useData";
import { Alert, Button, buttonClass, Card, EmptyState, Field, Input, Select, Spinner, Textarea } from "./ui";

type Load = { subject_grade_level_id: number; subject: string; grade_level: string };

const MAX_BYTES = 20 * 1024 * 1024;

export function LessonForm({ lesson }: { lesson?: Lesson }) {
  const router = useRouter();
  const loads = useData<{ loads: Load[] }>("teacher-subjects");
  const lookups = useData<Lookups>("lookups");
  const [file, setFile] = useState<File | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const errors = error?.errors ?? {};
  const tooBig = !!file && file.size > MAX_BYTES;

  if (loads.error || lookups.error) return <Alert>{loads.error ?? lookups.error}</Alert>;
  if (!loads.data || !lookups.data) return <Spinner />;

  // One option per subject + grade level, however many sections the teacher has.
  const classes = new Map(
    loads.data.loads.map((l) => [l.subject_grade_level_id, `${l.subject} · ${l.grade_level}`]),
  );
  if (lesson && !classes.has(lesson.subject_grade_level_id)) {
    classes.set(lesson.subject_grade_level_id, `${lesson.subject} · ${lesson.grade_level}`);
  }

  if (classes.size === 0) {
    return (
      <Card>
        <EmptyState title="Pick your subjects first">
          You can post a lesson only to a subject and grade level you teach.
          <div className="mt-4">
            <Link href="/my-subjects" className={buttonClass()}>
              Go to My Subjects
            </Link>
          </div>
        </EmptyState>
      </Card>
    );
  }

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (tooBig) return;
    setBusy(true);
    setError(null);
    try {
      const body = new FormData(e.currentTarget);
      if (!file) body.delete("file");
      const data = await api<{ lesson_id: number }>(lesson ? `lessons/${lesson.lesson_id}` : "lessons", {
        method: "POST",
        body,
      });
      router.push(`/lessons/${data.lesson_id}`);
    } catch (err) {
      setError(err as ApiError);
      setBusy(false);
    }
  }

  return (
    <Card className="p-5 sm:p-6">
      <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
        {error && (
          <div className="sm:col-span-2">
            <Alert>{error.message}</Alert>
          </div>
        )}

        <Field label="Subject and grade level" error={errors.subject_grade_level_id} className="sm:col-span-2">
          <Select name="subject_grade_level_id" defaultValue={lesson?.subject_grade_level_id ?? ""} required>
            <option value="">Choose…</option>
            {[...classes].map(([id, label]) => (
              <option key={id} value={id}>
                {label}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Trimester" error={errors.trimester_id}>
          <Select name="trimester_id" defaultValue={lesson?.trimester_id ?? ""} required>
            <option value="">Choose…</option>
            {lookups.data.trimesters.map((t) => (
              <option key={t.trimester_id} value={t.trimester_id}>
                {t.name}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Module number (optional)" error={errors.module_number}>
          <Input name="module_number" type="number" min={1} max={999} defaultValue={lesson?.module_number ?? ""} />
        </Field>
        <Field label="Title" error={errors.title} className="sm:col-span-2">
          <Input name="title" maxLength={200} defaultValue={lesson?.title} required />
        </Field>
        <Field label="Description (optional)" error={errors.description} className="sm:col-span-2">
          <Textarea name="description" rows={4} maxLength={5000} defaultValue={lesson?.description ?? ""} />
        </Field>

        <div className="sm:col-span-2">
          <span className="mb-1.5 block text-sm font-medium text-slate-700">
            {lesson ? "Replace the PDF (optional)" : "Lesson PDF"}
          </span>
          <label className="relative flex cursor-pointer flex-col items-center rounded-xl border-2 border-dashed border-slate-300 px-4 py-8 text-center hover:border-brand-500 hover:bg-brand-50/50 focus-within:border-brand-600">
            <FileUp className="mb-2 size-7 text-brand-600" />
            <span className="max-w-full truncate text-sm font-medium text-slate-800">
              {file ? file.name : "Choose a PDF or drop it here"}
            </span>
            <span className="mt-1 text-xs text-slate-500">
              {file ? formatSize(file.size) : lesson ? `Current file: ${lesson.file_name}` : "PDF only, up to 20 MB"}
            </span>
            <input
              type="file"
              name="file"
              accept="application/pdf,.pdf"
              required={!lesson}
              onChange={(e) => setFile(e.target.files?.[0] ?? null)}
              className="absolute inset-0 cursor-pointer opacity-0"
            />
          </label>
          {(tooBig || errors.file) && (
            <p className="mt-1 text-xs font-medium text-red-600">
              {tooBig ? "The PDF must be 20 MB or smaller." : errors.file[0]}
            </p>
          )}
        </div>

        <div className="flex justify-end gap-2 sm:col-span-2">
          <Button type="button" variant="secondary" onClick={() => router.back()}>
            Cancel
          </Button>
          <Button type="submit" loading={busy}>
            {lesson ? "Save changes" : "Post lesson"}
          </Button>
        </div>
      </form>
    </Card>
  );
}
