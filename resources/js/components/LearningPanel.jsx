import { useEffect, useState } from 'react';
import { client } from '../api';

function GalleryThumb({ orgId, item }) {
    const [src, setSrc] = useState(null);
    useEffect(() => {
        let blobUrl;
        const mime = item.mime_type || '';
        const isImage = mime.startsWith('image/');
        if (!isImage) return undefined;
        client
            .get(`/organizations/${orgId}/gallery-items/${item.id}/file`, { responseType: 'blob' })
            .then((res) => {
                blobUrl = URL.createObjectURL(res.data);
                setSrc(blobUrl);
            })
            .catch(() => setSrc(null));
        return () => {
            if (blobUrl) URL.revokeObjectURL(blobUrl);
        };
    }, [orgId, item.id, item.mime_type]);

    if (!src) {
        return (
            <div className="h-24 rounded-lg bg-stone-100 flex items-center justify-center text-[10px] text-stone-400">
                …
            </div>
        );
    }
    return (
        <img src={src} alt="" className="h-24 w-full object-cover rounded-lg border border-stone-100" />
    );
}

export function LearningPanel({
    user,
    orgId,
    myChildren,
    teacherRoster,
    learningDiary,
    learningCurriculum,
    learningAppraisals,
    learningGallery,
}) {
    const [albumOpen, setAlbumOpen] = useState(false);
    const [albumDetail, setAlbumDetail] = useState(null);
    const [albumLoading, setAlbumLoading] = useState(false);

    const childId = myChildren?.[0]?.id;

    async function openAppraisalPdf(appraisalId) {
        if (!childId) return;
        try {
            const res = await client.get(
                `/organizations/${orgId}/children/${childId}/appraisals/${appraisalId}/pdf`,
                { responseType: 'blob' }
            );
            const url = URL.createObjectURL(res.data);
            window.open(url, '_blank', 'noopener,noreferrer');
            setTimeout(() => URL.revokeObjectURL(url), 120_000);
        } catch {
            // ignore
        }
    }

    async function openAlbum(albumId) {
        setAlbumOpen(true);
        setAlbumLoading(true);
        setAlbumDetail(null);
        try {
            const res = await client.get(`/organizations/${orgId}/gallery-albums/${albumId}`);
            setAlbumDetail(res.data);
        } catch {
            setAlbumDetail(null);
        } finally {
            setAlbumLoading(false);
        }
    }

    return (
        <div className="space-y-6">
            {user.role === 'parent' && myChildren?.[0] && (
                <p className="text-xs text-stone-500">
                    Feed for{' '}
                    <span className="font-medium text-stone-700">{myChildren[0].first_name}</span>
                </p>
            )}
            {user.role === 'teacher' && teacherRoster && (
                <p className="text-xs text-stone-500">
                    Room <span className="font-medium text-stone-700">{teacherRoster.roomName}</span> ·
                    curriculum & gallery
                </p>
            )}

            {user.role === 'parent' && (
                <section>
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                        Diary
                    </h3>
                    {learningDiary.length === 0 ? (
                        <p className="text-sm text-stone-500">No diary entries yet.</p>
                    ) : (
                        <ul className="space-y-2">
                            {learningDiary.map((row) => (
                                <li
                                    key={row.id}
                                    className="rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm"
                                >
                                    <p className="text-xs text-stone-500">
                                        {row.entry_date}{' '}
                                        <span className="capitalize">
                                            {(row.status || '').replace(/_/g, ' ')}
                                        </span>
                                    </p>
                                    {row.title && (
                                        <p className="font-medium text-stone-800 mt-1">{row.title}</p>
                                    )}
                                    <p className="text-xs text-stone-600 mt-1 whitespace-pre-wrap">
                                        {row.body}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            <section>
                <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                    Curriculum
                </h3>
                {learningCurriculum.length === 0 ? (
                    <p className="text-sm text-stone-500">No curriculum posts yet.</p>
                ) : (
                    <ul className="space-y-2">
                        {learningCurriculum.map((row) => (
                            <li
                                key={row.id}
                                className="rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm"
                            >
                                <p className="text-xs text-stone-500">
                                    Week of {row.week_start_date}{' '}
                                    <span className="capitalize">
                                        {(row.status || '').replace(/_/g, ' ')}
                                    </span>
                                </p>
                                <p className="font-medium text-stone-800 mt-1">{row.title}</p>
                                <p className="text-xs text-stone-600 mt-1 whitespace-pre-wrap">{row.body}</p>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            {user.role === 'parent' && (
                <section>
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                        Appraisals
                    </h3>
                    {learningAppraisals.length === 0 ? (
                        <p className="text-sm text-stone-500">No appraisals yet.</p>
                    ) : (
                        <ul className="space-y-2">
                            {learningAppraisals.map((row) => (
                                <li
                                    key={row.id}
                                    className="rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p className="text-xs text-stone-500">
                                                {row.period_label}{' '}
                                                <span className="capitalize">
                                                    {(row.status || '').replace(/_/g, ' ')}
                                                </span>
                                            </p>
                                            <p className="text-xs text-stone-600 mt-1 whitespace-pre-wrap line-clamp-4">
                                                {row.body}
                                            </p>
                                        </div>
                                        {(row.status === 'published' || row.status === 'Published') && (
                                            <button
                                                type="button"
                                                onClick={() => openAppraisalPdf(row.id)}
                                                className="shrink-0 text-xs font-medium text-amber-950 bg-amber-100 border border-amber-200/80 px-2.5 py-1 rounded-lg"
                                            >
                                                PDF
                                            </button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            <section>
                <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                    Gallery
                </h3>
                {learningGallery.length === 0 ? (
                    <p className="text-sm text-stone-500">No albums yet.</p>
                ) : (
                    <ul className="space-y-2">
                        {learningGallery.map((row) => (
                            <li key={row.id}>
                                <button
                                    type="button"
                                    onClick={() => openAlbum(row.id)}
                                    className="w-full text-left rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm hover:border-amber-200 transition-colors"
                                >
                                    <p className="font-medium text-stone-800">{row.title}</p>
                                    <p className="text-xs text-stone-500 mt-1">
                                        {row.album_date}{' '}
                                        <span className="capitalize">
                                            {(row.status || '').replace(/_/g, ' ')}
                                        </span>
                                        {row.items_count != null ? ` · ${row.items_count} items` : ''}
                                    </p>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            {albumOpen && (
                <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
                    <div className="w-full max-w-lg rounded-2xl bg-white shadow-xl border border-stone-200 p-5 max-h-[85vh] overflow-y-auto">
                        <div className="flex justify-between items-start gap-2 mb-3">
                            <h4 className="font-semibold text-stone-900">
                                {albumDetail?.title ?? 'Album'}
                            </h4>
                            <button
                                type="button"
                                onClick={() => {
                                    setAlbumOpen(false);
                                    setAlbumDetail(null);
                                }}
                                className="text-sm text-stone-500 hover:text-stone-800"
                            >
                                Close
                            </button>
                        </div>
                        {albumLoading && <p className="text-sm text-stone-500">Loading…</p>}
                        {!albumLoading && albumDetail?.items && (
                            <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                {albumDetail.items.map((item) => (
                                    <div key={item.id} className="space-y-1">
                                        <GalleryThumb orgId={orgId} item={item} />
                                        {item.caption && (
                                            <p className="text-[10px] text-stone-500 line-clamp-2">
                                                {item.caption}
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
