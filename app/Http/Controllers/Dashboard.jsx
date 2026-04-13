import React, { useEffect, useState } from 'react';
import { usePage, router } from '@inertiajs/react';

export default function Dashboard({ family, tasks, groceryList, mealPlans, personalTasks, mustJoinFamily }) {
    const { auth } = usePage().props;
    const [items, setItems] = useState(groceryList);
    const [newPersonalTask, setNewPersonalTask] = useState('');
    const [mealName, setMealName] = useState('');

    // WebSocket: Listen for Smart Grocery Sync
    useEffect(() => {
        if (mustJoinFamily) return;

        window.Echo.private(`family.${auth.user.family_id}`)
            .listen('ShoppingListUpdated', (e) => {
                setItems((prev) => [...prev, e.item]);
            });
    }, []);

    const claimTask = (taskId) => {
        router.post(`/tasks/${taskId}/claim`, {}, {
            preserveScroll: true,
            onSuccess: () => alert('Task Claimed!')
        });
    };

    const addMeal = (e) => {
        e.preventDefault();
        router.post('/meals/plan', { meal_name: mealName, planned_at: new Date().toISOString().split('T')[0] });
        setMealName('');
    };

    const addPersonalTask = (e) => {
        e.preventDefault();
        router.post('/personal-tasks', { title: newPersonalTask });
        setNewPersonalTask('');
    };

    if (mustJoinFamily) {
        return (
            <div className="flex flex-col items-center justify-center min-h-screen bg-gray-100 p-4">
                <div className="bg-white p-8 rounded-xl shadow-md w-full max-w-md">
                    <h1 className="text-2xl font-bold mb-6">Welcome to FamilyHub</h1>
                    <form onSubmit={(e) => { e.preventDefault(); router.post('/families', { name: e.target.name.value }); }} className="mb-6">
                        <label className="block text-sm font-medium mb-1">Create a Family</label>
                        <input name="name" className="w-full border rounded p-2 mb-2" placeholder="The Robinsons" required />
                        <button className="w-full bg-indigo-600 text-white py-2 rounded">Start New Family</button>
                    </form>
                    <div className="border-t pt-6">
                        <form onSubmit={(e) => { e.preventDefault(); router.post('/families/join', { invite_code: e.target.code.value }); }}>
                            <label className="block text-sm font-medium mb-1">Join with Code</label>
                            <input name="code" className="w-full border rounded p-2 mb-2" placeholder="ABC123XY" required />
                            <button className="w-full bg-gray-800 text-white py-2 rounded">Join Family</button>
                        </form>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="p-6 max-w-7xl mx-auto bg-gray-50 min-h-screen">
            <header className="mb-8 flex justify-between items-center">
                <div>
                    <h1 className="text-3xl font-extrabold text-gray-900">{family.name} Hub</h1>
                    <p className="text-sm text-gray-500">Invite Code: <span className="font-mono font-bold text-indigo-600">{family.invite_code}</span></p>
                </div>
                <div className="text-right">
                    <p className="font-medium">{auth.user.name}</p>
                    <span className="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">Active in Hub</span>
                </div>
            </header>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                {/* Magic Meal Planner */}
                <section className="bg-white shadow-sm border border-gray-100 rounded-xl p-5">
                    <h2 className="text-lg font-bold mb-4 flex items-center">🍲 Meal Planner</h2>
                    <form onSubmit={addMeal} className="flex gap-2 mb-4">
                        <input value={mealName} onChange={e => setMealName(e.target.value)} className="flex-1 border-gray-200 rounded-lg text-sm" placeholder="Add meal (e.g. Mushroom Soup)" />
                        <button className="bg-indigo-50 text-indigo-600 px-3 py-1 rounded-lg text-sm font-bold">+</button>
                    </form>
                    <div className="space-y-3">
                        {mealPlans.map(plan => (
                            <div key={plan.id} className="text-sm p-2 bg-gray-50 rounded border-l-4 border-indigo-400">
                                <p className="font-bold">{plan.meal.name}</p>
                                <p className="text-xs text-gray-500">{plan.planned_at}</p>
                            </div>
                        ))}
                    </div>
                </section>

                {/* Smart Grocery Sync */}
                <section className="bg-white shadow-sm border border-gray-100 rounded-xl p-5">
                    <h2 className="text-lg font-bold mb-4 flex items-center">🛒 Shopping List</h2>
                    <div className="space-y-2">
                        {items.map((item) => (
                            <div key={item.id} className="flex items-center justify-between p-2 hover:bg-gray-50 rounded transition">
                                <span className={item.is_bought ? 'line-through text-gray-400' : ''}>{item.name}</span>
                                <span className="text-[10px] uppercase font-bold text-gray-400 bg-gray-100 px-2 py-0.5 rounded">{item.category}</span>
                            </div>
                        ))}
                    </div>
                </section>

            {/* Bounty Board */}
                <section className="bg-white shadow-sm border border-gray-100 rounded-xl p-5">
                    <h2 className="text-lg font-bold mb-4 flex items-center">🏆 Bounty Board</h2>
                {tasks.map(task => (
                        <div key={task.id} className="flex justify-between items-center border-b border-gray-50 py-3">
                            <span className="text-sm font-medium">{task.title}</span>
                        <button 
                            onClick={() => claimTask(task.id)}
                            disabled={task.claimed_by}
                                className="text-xs font-bold px-3 py-1 bg-indigo-600 text-white rounded-full disabled:bg-gray-100 disabled:text-gray-400"
                        >
                                {task.claimed_by ? (task.claimant?.name || 'Claimed') : 'Claim'}
                        </button>
                    </div>
                ))}
            </section>

                {/* Personal Agenda */}
                <section className="bg-white shadow-sm border border-gray-100 rounded-xl p-5 md:col-span-2 lg:col-span-1">
                    <h2 className="text-lg font-bold mb-4 flex items-center">🔐 Personal Agenda</h2>
                    <form onSubmit={addPersonalTask} className="mb-4">
                        <input value={newPersonalTask} onChange={e => setNewPersonalTask(e.target.value)} className="w-full border-gray-200 rounded-lg text-sm" placeholder="Private to-do..." />
                    </form>
                    <ul className="space-y-2 text-sm">
                        {personalTasks.map(pt => <li key={pt.id} className="flex items-center gap-2"><div className="w-2 h-2 rounded-full bg-yellow-400" /> {pt.title}</li>)}
                    </ul>
                </section>
            </div>
        </div>
    );
}