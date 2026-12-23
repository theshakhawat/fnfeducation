import { Eye, Mail } from 'lucide-react';
import Badge from '@/Components/Badge';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import FilterBar from '@/Components/FilterBar';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn, formatDate } from '@/lib/utils';

export default function MessagesIndex({ messages, filters }) {
    return (
        <AdminLayout title="Messages">
            <PageHeader title="Messages" description="Messages sent from the website's Contact Us page." />

            <Card>
                <FilterBar
                    url="/admin/messages"
                    filters={filters}
                    searchPlaceholder="Search name, phone, email or subject…"
                    selects={[
                        {
                            name: 'status',
                            placeholder: 'All messages',
                            options: [
                                { value: 'unread', label: 'Unread' },
                                { value: 'read', label: 'Read' },
                            ],
                        },
                    ]}
                />

                {messages.data.length ? (
                    <Table>
                        <THead>
                            <Th>From</Th>
                            <Th>Subject</Th>
                            <Th>Received</Th>
                            <Th>Status</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {messages.data.map((message) => (
                                <Tr key={message.id}>
                                    <Td>
                                        <p className={cn('max-w-52 truncate text-slate-800', message.read_at ? 'font-medium' : 'font-bold')}>{message.name}</p>
                                        <p className="max-w-52 truncate text-xs text-slate-500">{message.phone}</p>
                                    </Td>
                                    <Td>
                                        <p className={cn('max-w-72 truncate', !message.read_at && 'font-semibold text-slate-800')}>{message.subject}</p>
                                        <p className="max-w-72 truncate text-xs text-slate-500">{message.message}</p>
                                    </Td>
                                    <Td className="whitespace-nowrap">{formatDate(message.created_at)}</Td>
                                    <Td>
                                        <Badge tone={message.read_at ? 'gray' : 'amber'}>{message.read_at ? 'Read' : 'New'}</Badge>
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end">
                                            <Button href={`/admin/messages/${message.id}`} variant="soft" size="sm">
                                                <Eye className="h-4 w-4" /> View
                                            </Button>
                                        </div>
                                    </Td>
                                </Tr>
                            ))}
                        </TBody>
                    </Table>
                ) : (
                    <EmptyState icon={Mail} title="No messages found" description="Messages from the Contact Us page will appear here." />
                )}

                <Pagination meta={messages} />
            </Card>
        </AdminLayout>
    );
}
